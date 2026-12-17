<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\Visma;

use Municipio\Kulturkortet\MunicipioAuth\controller\MunicipioAuthControllerInterface;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthQueryVars;
use Municipio\Kulturkortet\MunicipioAuth\user\MunicipioAuthenticatedUserInterface;
use Municipio\Kulturkortet\MunicipioAuth\views\MunicipioAuthViewFactoryInterface;
use WpService\Contracts\AddQueryArg;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\IsWpError;
use WpService\Contracts\WpRemoteGet;
use WpService\Contracts\WpRemoteRetrieveBody;

class VismaAuthController implements MunicipioAuthControllerInterface
{
    public const SESSION_QUERY_ARG = 'ts_session_id';

    public static function createDefault(
        HomeUrl&AddQueryArg&WpRemoteGet&WpRemoteRetrieveBody&IsWpError $wpService,
        VismaAuthConfigInterface $config,
    ): self {
        return new self(
            new VismaApi($config, $wpService),
            new VismaAuthorizedUserFactory(),
        );
    }

    public function __construct(
        private VismaApiInterface $api,
        private VismaAuthorizedUserFactoryInterface $authorizedUserFactory = new VismaAuthorizedUserFactory(),
    ) {}

    public function validateUser(?MunicipioAuthenticatedUserInterface $user): ?MunicipioAuthenticatedUserInterface
    {
        // No additional validation needed, as we rely on Visma's session validation
        return $user && $user->getSSN() ? $user : null;
    }

    public function tryLogoutUser(?MunicipioAuthenticatedUserInterface $user): void
    {
        try {
            $this->api->remoteApiLogout($user);
        } catch (\Exception $e) {
            // Log the error but don't disrupt the user experience
            error_log('Failed to log out from Visma: ' . $e->getMessage());
        }
    }

    /**
     * Returns a local link that starts the Visma login when clicked. The Visma session is created only then,
     * so the page with the link holds nothing personal and can be cached.
     */
    public function getLoginUrl(MunicipioAuthNavigationInterface $navigation): string
    {
        return $navigation->getModifiedHomeUrl(
            removeQueryArgs: [self::SESSION_QUERY_ARG, MunicipioAuthQueryVars::ACTION],
            addQueryArgs: [MunicipioAuthQueryVars::ACTION => MunicipioAuthQueryVars::LOGIN],
        );
    }

    public function render(MunicipioAuthViewFactoryInterface $viewFactory, MunicipioAuthNavigationInterface $navigation): string
    {
        if ($navigation->getQueryParameter(MunicipioAuthQueryVars::ACTION) === MunicipioAuthQueryVars::LOGIN) {
            return $this->handleLogin($viewFactory, $navigation);
        }

        if ($this->api->shouldRemoteGetApiSession($navigation)) {
            return $this->handleCanGetSession($viewFactory, $navigation);
        }

        // no session: show the login link
        return $this->handleHasNoSession($viewFactory, $navigation);
    }

    protected function handleHasNoSession(MunicipioAuthViewFactoryInterface $viewFactory, MunicipioAuthNavigationInterface $navigation): string
    {
        return $viewFactory->whenAnonymous($this->getLoginUrl($navigation), $navigation);
    }

    /**
     * Creates the Visma session for a click on the login link and sends the browser to Visma.
     */
    protected function handleLogin(MunicipioAuthViewFactoryInterface $viewFactory, MunicipioAuthNavigationInterface $navigation): string
    {
        try {
            $redirectUrl = $this->api->remoteApiLogin($navigation);
            if (!$redirectUrl) {
                throw new \Exception('Failed to get redirect URL from Visma');
            }
            $navigation->redirect($redirectUrl);
            return '';
        } catch (\Exception $e) {
            return $viewFactory->whenError($e->getMessage(), $navigation, $this->getLoginUrl($navigation));
        }
    }

    protected function handleCanGetSession(MunicipioAuthViewFactoryInterface $viewFactory, MunicipioAuthNavigationInterface $navigation): string
    {
        try {
            $session = $this->api->remoteApiGetSession($navigation);
            if ($session) {
                $user = $this->validateUser($this->authorizedUserFactory->createAuthorizedUser($session));
                if (!$user) {
                    // return $viewFactory->whenAnonymous($navigation->getHomeUrl(), $navigation);
                    $navigation->redirect($navigation->getModifiedHomeUrl(removeQueryArgs: [self::SESSION_QUERY_ARG])); // session invalid, redirect to clean home to start over
                    return '';
                }
                return $viewFactory->whenAuthenticated($user, $navigation);
            }
            throw new \Exception('Invalid session');
        } catch (\Exception $e) {
            return $viewFactory->whenError($e->getMessage(), $navigation, $this->getLoginUrl($navigation));
        }
    }
}
