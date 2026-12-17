<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\PageCache;

use Municipio\HooksRegistrar\Hookable;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\CookieStrategyInterface;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\SecureMunicipioAuthConfigInterface;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthQueryVars;
use Municipio\Kulturkortet\MunicipioAuth\Visma\VismaAuthController;
use WpService\Contracts\AddFilter;
use WpService\Contracts\DoAction;
use WpService\Contracts\NocacheHeaders;

/**
 * Decides how LiteSpeed may cache a page with a Kulturkortet block.
 *
 * The view for a visitor who is not logged in is the same for everyone, so it may be cached. A logged-in visitor
 * gets LiteSpeed Cache's own vary cookie, so they never get that cached view. Views for a logged-in visitor,
 * a returning login, a login click or a logout are never cached.
 */
class KulturkortetPageCache implements Hookable
{
    public const NO_CACHE_REASON = 'Kulturkortet: personal content';
    public const VARY_KEY = 'kulturkortet';

    /** @param CookieStrategyInterface $cookieStrategy The same instance as the login controllers, so a login or logout in this request counts. */
    public function __construct(
        private AddFilter&DoAction&NocacheHeaders $wpService,
        private CookieStrategyInterface $cookieStrategy,
        private SecureMunicipioAuthConfigInterface $authConfig,
    ) {}

    /** Runs on every page, so the vary cookie stays right when a logged-in visitor moves around the site. */
    public function addHooks(): void
    {
        $this->wpService->addFilter('litespeed_vary', [$this, 'addVary']);
    }

    /** Turns off the page cache when the view is personal. Called when a Kulturkortet block renders. */
    public function apply(MunicipioAuthNavigationInterface $navigation): void
    {
        if ($this->isPersonal($navigation)) {
            $this->wpService->doAction('litespeed_control_set_nocache', self::NO_CACHE_REASON);
            $this->wpService->nocacheHeaders();
        }
    }

    public function isPersonal(MunicipioAuthNavigationInterface $navigation): bool
    {
        return $this->isLoggedIn() || $navigation->getQueryParameter(VismaAuthController::SESSION_QUERY_ARG) !== null || $navigation->getQueryParameter(MunicipioAuthQueryVars::ACTION) !== null;
    }

    /**
     * Puts logged-in visitors in their own cache group. LiteSpeed reads the vary at the end of the request, after a
     * login or logout has set the cookie.
     *
     * @param mixed $vary The vary entries from LiteSpeed Cache and other plugins.
     */
    public function addVary(mixed $vary): array
    {
        $vary = is_array($vary) ? $vary : [];

        if ($this->isLoggedIn()) {
            $vary[self::VARY_KEY] = 1;
        }

        return $vary;
    }

    private function isLoggedIn(): bool
    {
        return $this->cookieStrategy->getCookie($this->authConfig) !== null;
    }
}
