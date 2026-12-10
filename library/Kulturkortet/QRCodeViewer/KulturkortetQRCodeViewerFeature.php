<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\QRCodeViewer;

use AcfService\AcfService;
use Municipio\HooksRegistrar\Hookable;
use Municipio\AppleWallet\ApplePassDataStore;
use Municipio\AppleWallet\ApplePassGenerator;
use Municipio\AppleWallet\ApplePassTemplateLoader;
use Municipio\GoogleWallet\GoogleWalletLinkFactory;
use Municipio\GoogleWallet\GoogleWalletObjectFactory;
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
use Municipio\Kulturkortet\Wallet\ApplePassCreateViewFactory;
use Municipio\Kulturkortet\Wallet\ApplePassDownloadController;
use Municipio\Kulturkortet\Wallet\ApplePassPlaceholderFactory;
use Municipio\Kulturkortet\Wallet\GoogleWalletPlaceholderFactory;
use Municipio\Kulturkortet\Wallet\TicketApplePassGenerator;
use Municipio\Kulturkortet\Wallet\TicketGoogleWalletLinkFactory;
use Municipio\Kulturkortet\Wallet\WalletService;
use Municipio\Kulturkortet\Wallet\WalletButtonDataFactory;
use Municipio\Kulturkortet\Wallet\WalletSettings;
use WpService\Contracts\AddAction;
use WpService\WpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/*
 * Kulturkortet QR Code Viewer feature class
 */
class KulturkortetQRCodeViewerFeature implements Hookable
{
    /**
     * Constructor
     *
     * @param AddAction $wpService
     */
    public function __construct(
        private WpService $wpService,
        private AcfService $acfService,
        private EnqueueManagerInterface $enqueue,
        private CookieStrategyInterface $cookieStrategy,
        private KulturkortetPageCache $pageCache,
    ) {}

    /**
     * Enable the Kulturkortet QR Code Viewer feature.
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'registerBlock']);
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->wpService->addFilter('query_vars', [$this, 'registerQueryVars']);
        $this->wpService->addAction('template_redirect', [$this, 'handleApplePassCreate']);
        $this->wpService->addAction('template_redirect', [$this, 'handleApplePassDownload']);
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
            WalletService::APPLE_PASS_QUERY_VAR,
            WalletService::APPLE_PASS_CREATE_QUERY_VAR,
            WalletService::APPLE_PASS_EXPIRED_QUERY_VAR,
            WalletService::APPLE_PASS_FAILED_QUERY_VAR,
        ]));
    }

    public function enqueueAssets(): void
    {
        if (!$this->wpService->hasBlock('kulturkortet/qr-code-viewer')) {
            return;
        }

        $this->enqueue->add('js/kulturkortetQR.js');
        $this->enqueue->add('css/kulturkortetQR.css');
    }

    public function registerBlock(): void
    {
        // https://make.wordpress.org/core/2026/03/03/php-only-block-registration/

        $this->wpService->registerBlockType(
            'kulturkortet/qr-code-viewer',
            [
                'title' => $this->wpService->__('Kulturkortet QR Code Viewer', 'municipio'),
                'render_callback' => [$this, 'render'],
                'supports' => [
                    'autoRegister' => true,
                ],
                'attributes' => [
                    'profileLink' => [
                        'label' => $this->wpService->__('Link profile page', 'municipio'),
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

        $walletSettings = new WalletSettings($this->acfService);
        $walletService = new WalletService($walletSettings->getApplePassCardConfig(), $this->createApplePassDataStore());
        $googleWalletCardConfig = $walletSettings->getGoogleWalletCardConfig();
        $googleWalletLinkFactory = new TicketGoogleWalletLinkFactory(
            new GoogleWalletLinkFactory(
                $googleWalletCardConfig,
                new GoogleWalletObjectFactory($googleWalletCardConfig->getTemplateDirectory()),
            ),
            new GoogleWalletPlaceholderFactory(),
        );
        $viewFactory = new KulturkortetQRCodeViewerAuthViewFactory(
            $this->wpService,
            new VitecService($this->wpService, new VitecConfig($this->acfService)),
            $attributes,
            new WalletButtonDataFactory($walletService, $googleWalletLinkFactory),
        );

        return $this->createSecureController()->render(
            $viewFactory,
            $navigation,
        );
    }

    /**
     * Handles a click on the Apple Wallet button. The user must be logged in, so the pass is created only for the
     * active ticket of the logged-in user, and the browser is sent on to the download. A failed attempt returns to the
     * ticket page with a notice.
     *
     * @return void
     */
    public function handleApplePassCreate(): void
    {
        if ((string) $this->wpService->getQueryVar(WalletService::APPLE_PASS_CREATE_QUERY_VAR) !== '1') {
            return;
        }

        $navigation = new MunicipioAuthNavigation($this->wpService);
        $viewFactory = new ApplePassCreateViewFactory(
            new VitecService($this->wpService, new VitecConfig($this->acfService)),
            new WalletService((new WalletSettings($this->acfService))->getApplePassCardConfig(), $this->createApplePassDataStore()),
        );

        // Checks the login cookie only, so anonymous clicks never reach the Visma login.
        $user = $this->createSecureController()->getAuthenticatedUser();
        if ($user !== null) {
            try {
                $viewFactory->whenAuthenticated($user, $navigation);
            } catch (\Exception $exception) {
                error_log('Unable to create Apple Wallet link: ' . $exception->getMessage());
            }
        }

        $redirectUrl = $viewFactory->getApplePassUrl()
            ?? $navigation->getModifiedHomeUrl(
                removeQueryArgs: [WalletService::APPLE_PASS_CREATE_QUERY_VAR],
                addQueryArgs: [WalletService::APPLE_PASS_FAILED_QUERY_VAR => '1'],
            );
        if ($this->wpService->wpSafeRedirect($redirectUrl)) {
            exit;
        }
    }

    /**
     * Handles a one-time Apple Wallet pass request.
     *
     * @return void
     */
    public function handleApplePassDownload(): void
    {
        if ($this->wpService->getQueryVar(WalletService::APPLE_PASS_QUERY_VAR) === '') {
            return;
        }

        $appleWalletCardConfig = (new WalletSettings($this->acfService))->getApplePassCardConfig();
        (new ApplePassDownloadController(
            $this->wpService,
            $this->createApplePassDataStore(),
            new TicketApplePassGenerator(
                new ApplePassPlaceholderFactory(),
                new ApplePassGenerator(
                    $appleWalletCardConfig,
                    new ApplePassTemplateLoader($appleWalletCardConfig->getTemplateDirectory()),
                ),
            ),
        ))->handle(new MunicipioAuthNavigation($this->wpService));
    }

    /** @return ApplePassDataStore Stores Apple pass data behind one-time Kulturkortet tokens. */
    private function createApplePassDataStore(): ApplePassDataStore
    {
        return new ApplePassDataStore($this->wpService, WalletService::APPLE_PASS_TRANSIENT_PREFIX);
    }

    /** @return SecureMunicipioAuthController The Visma login, wrapped in the cookie and JWT checks of the ticket page. */
    private function createSecureController(): SecureMunicipioAuthController
    {
        $vismaAuthController = VismaAuthController::createDefault($this->wpService, new VismaAuthConfig($this->acfService));

        return new SecureMunicipioAuthController(
            $vismaAuthController,
            new SecureMunicipioAuthConfig(),
            $this->cookieStrategy,
        );
    }
}
