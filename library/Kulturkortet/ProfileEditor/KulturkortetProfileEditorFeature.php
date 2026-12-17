<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\ProfileEditor;

use AcfService\Contracts\GetField;
use Municipio\HooksRegistrar\Hookable;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\CookieStrategyInterface;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\SecureMunicipioAuthConfig;
use Municipio\Kulturkortet\MunicipioAuth\controller\secure\SecureMunicipioAuthController;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigation;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthQueryVars;
use Municipio\Kulturkortet\MunicipioAuth\Visma\VismaAuthConfig;
use Municipio\Kulturkortet\MunicipioAuth\Visma\VismaAuthController;
use Municipio\Kulturkortet\PageCache\KulturkortetPageCache;
use Municipio\Kulturkortet\Vitec\VitecConfig;
use Municipio\Kulturkortet\Vitec\VitecService;
use Municipio\Kulturkortet\Wallet\WalletService;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\IsWpError;
use WpService\Contracts\RegisterBlockType;
use WpService\Contracts\WpCacheGet;
use WpService\Contracts\WpCacheSet;
use WpService\Contracts\WpRemoteGet;
use WpService\Contracts\WpRemoteRetrieveBody;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class KulturkortetProfileEditorFeature implements Hookable
{
    public function __construct(
        private AddAction&AddFilter&RegisterBlockType&HomeUrl&IsWpError&WpRemoteGet&WpRemoteRetrieveBody&WpCacheGet&WpCacheSet&__ $wpService,
        private GetField $acfService,
        private EnqueueManagerInterface $enqueue,
        private CookieStrategyInterface $cookieStrategy,
        private KulturkortetPageCache $pageCache,
    ) {}

    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'registerBlock']);
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->wpService->addFilter('query_vars', [$this, 'registerQueryVars']);
    }

    /**
     * Registers the login flow's query parameters.
     *
     * @param array<int, string> $queryVars
     * @return array<int, string>
     */
    public function registerQueryVars(array $queryVars): array
    {
        return array_values(array_unique([
            ...$queryVars,
            VismaAuthController::SESSION_QUERY_ARG,
            MunicipioAuthQueryVars::ACTION,
        ]));
    }

    public function enqueueAssets(): void
    {
        if (!$this->wpService->hasBlock('kulturkortet/profile-editor')) {
            return;
        }

        $this->enqueue->add('css/kulturkortetProfileEditor.css');
    }

    function registerBlock(): void
    {
        // https://make.wordpress.org/core/2026/03/03/php-only-block-registration/

        $this->wpService->registerBlockType(
            'kulturkortet/profile-editor',
            [
                'title' => $this->wpService->__('Kulturkortet Profile Editor', 'municipio'),
                'render_callback' => [$this, 'render'],
                'supports' => [
                    'autoRegister' => true,
                ],
                'attributes' => [
                    'ticketLink' => [
                        'label' => $this->wpService->__('Link to the ticket', 'municipio'),
                        'type' => 'string',
                        'default' => '',
                    ],
                    'renewLink' => [
                        'label' => $this->wpService->__('Link to renew/buy page', 'municipio'),
                        'type' => 'string',
                        'default' => '',
                    ]
                ],
            ],
        );
    }

    function render(array $attributes): string
    {
        $navigation = new MunicipioAuthNavigation(
            $this->wpService,
            requestOnlyQueryArgs: [WalletService::APPLE_PASS_EXPIRED_QUERY_VAR, WalletService::APPLE_PASS_FAILED_QUERY_VAR],
        );
        $this->pageCache->apply($navigation);
        $vismaAuthController = VismaAuthController::createDefault($this->wpService, new VismaAuthConfig($this->acfService));

        $secureController = new SecureMunicipioAuthController(
            $vismaAuthController,
            new SecureMunicipioAuthConfig(),
            $this->cookieStrategy,
        );

        $viewFactory = new KulturkortetProfileEditorAuthViewFactory($this->wpService, new VitecService($this->wpService, new VitecConfig($this->acfService)), $attributes);

        return $secureController->render(
            $viewFactory,
            $navigation,
        );
    }
}
