<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\QRCodeViewer;

use Municipio\Helper\ComponentBladeService;
use ComponentLibrary\Renderer\Renderer as BladeRenderer;
use ComponentLibrary\Renderer\RendererInterface;
use Municipio\Helper\DateFormat;
use Municipio\Kulturkortet\Helper\ActionCreator;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use Municipio\Kulturkortet\MunicipioAuth\user\MunicipioAuthenticatedUserInterface;
use Municipio\Kulturkortet\MunicipioAuth\views\MunicipioAuthViewFactoryInterface;
use Municipio\Kulturkortet\Vitec\VitecServiceInterface;
use Municipio\Kulturkortet\Wallet\WalletButtonDataFactory;
use Municipio\Kulturkortet\Wallet\WalletService;
use WpService\Contracts\GetLocale;
use WpService\Contracts\__;
use WpService\Contracts\WpCacheGet;
use WpService\Contracts\WpCacheSet;

class KulturkortetQRCodeViewerAuthViewFactory implements MunicipioAuthViewFactoryInterface
{
    public function __construct(
        private WpCacheGet&WpCacheSet&__&GetLocale $wpService,
        private VitecServiceInterface $vitecService,
        private array $attributes = [],
        private ?WalletButtonDataFactory $walletButtonDataFactory = null,
        private ?RendererInterface $renderer = null,
    ) {}

    public static function getTemplateDir(): string
    {
        return __DIR__ . '/views';
    }

    public function whenAuthenticated(MunicipioAuthenticatedUserInterface $user, MunicipioAuthNavigationInterface $navigation): string
    {
        $ticket = $this->vitecService->tryGetTicket($user->getSSN());

        if (!$ticket) {
            return $this->renderWithModel($navigation, 'kulturkortet-qr-simple', [
                'lang' => [
                    'heading' => $this->wpService->__('Your Kulturkort', 'municipio'),
                    'content' => '',
                    'actionLabel' => $this->wpService->__('Log out', 'municipio'),
                ],
                'url' => $navigation->getModifiedHomeUrl(addQueryArgs: ['action' => 'logout']),
                'name' => $user->getName(),
                'notice' => [
                    'type' => 'info',
                    'message' =>[
                        'text' => $this->wpService->__('You do not have a valid Kulturkort.', 'municipio')
                    ],
                    'icon' => [
                        'name' => 'info',
                        'size' => 'md'
                    ]
                ]
            ]);
        }

        return $this->renderWithModel($navigation, 'kulturkortet-vitec-user', [
            'lang' => [
                'days' => $this->wpService->__('Days', 'municipio'),
                'yourCultureCard' => $this->wpService->__('Your Kulturkort', 'municipio'),
                'appleWallet' => $this->wpService->__('Add to Apple Wallet', 'municipio'),
                'googleWallet' => $this->wpService->__('Add to Google Wallet', 'municipio'),
            ],
            'actions' => $this->getActions($navigation, true),
            'profile' => [
                'firstname' => $ticket['firstname'] ?? '',
                'lastname' => $ticket['lastname'] ?? '',
            ],
            'ticket' => [
                'barcode' => $ticket['barcode'] ?? null,
                'validFrom' => $this->formatDate($ticket['validFrom'] ?? null),
                'validTo' => $this->formatDate($ticket['validUntil'] ?? null),
                'daysLeft' => $this->calculateDaysLeft($ticket['validUntil'] ?? null),
            ],
            'wallet' => $this->walletButtonDataFactory?->create($ticket, $navigation) ?? [],
        ]);
    }

    public function whenAnonymous(string $loginUrl, MunicipioAuthNavigationInterface $navigation): string
    {
        return $this->renderWithModel($navigation, 'kulturkortet-qr-simple', [
            'lang' => [
                'heading' => $this->wpService->__('Log in to view your kulturkort', 'municipio'),
                'content' => $this->wpService->__('To view your kulturkort, you must log in with BankId.', 'municipio'),
                'actionLabel' => $this->wpService->__('Log in', 'municipio'),
            ],
            'url' => $loginUrl,
            'isLogin' => true,
        ]);
    }

    public function whenLogOut(MunicipioAuthenticatedUserInterface $user, MunicipioAuthNavigationInterface $navigation, ?string $loginUrl = null): string
    {
        $loginUrl = $loginUrl ?? $navigation->getModifiedHomeUrl(removeQueryArgs: ['action']);

        return $this->renderWithModel($navigation, 'kulturkortet-qr-simple', [
            'lang' => [
                'heading' => $this->wpService->__('You have been successfully logged out', 'municipio'),
                'content' => $this->wpService->__('You have been successfully logged out from your kulturkort and BankId.', 'municipio'),
                'actionLabel' => $this->wpService->__('Login again', 'municipio'),
            ],
            'url' => $loginUrl ?? $navigation->getHomeUrl(),
        ]);
    }

    public function whenError(string $error, MunicipioAuthNavigationInterface $navigation, ?string $loginUrl = null): string
    {
        $loginUrl = $loginUrl ?? $navigation->getModifiedHomeUrl(removeQueryArgs: ['action']);

        return $this->renderWithModel($navigation, 'kulturkortet-qr-simple', [
            'lang' => [
                'heading' => $this->wpService->__('An error occurred', 'municipio'),
                'content' => $error,
                'actionLabel' => $this->wpService->__('Try again', 'municipio'),
            ],
            'url' => $loginUrl ?? $navigation->getHomeUrl(),
        ]);
    }

    /**
     * Renders the viewer and any Apple Wallet notice from the current URL, regardless of login state.
     *
     * @param MunicipioAuthNavigationInterface $navigation The viewer's current URL.
     * @param string $template The viewer template to render.
     * @param array $model Data specific to the viewer state.
     * @return string The rendered viewer.
     */
    private function renderWithModel(
        MunicipioAuthNavigationInterface $navigation,
        string $template,
        array $model,
    ): string {
        $renderer = $this->renderer ?? new BladeRenderer(
            ComponentBladeService::create([self::getTemplateDir()], $this->wpService)
        );

        $walletNotice = $this->getWalletNotice($navigation);

        return $renderer->render($template, [
            'attributes' => $this->attributes,
            'walletLang' => str_replace('_', '-', $this->wpService->getLocale()),
            'walletError' => $walletNotice['text'] ?? null,
            'walletNoticeQueryVar' => $walletNotice['queryVar'] ?? null,
            ...$model,
        ]);
    }

    /**
     * Returns the Apple Wallet notice for the current URL. A sign-out confirmation never shows a notice.
     *
     * @param MunicipioAuthNavigationInterface $navigation The viewer's current URL.
     * @return array{queryVar: string, text: string}|null The query parameter the notice belongs to and its text, or null.
     */
    private function getWalletNotice(MunicipioAuthNavigationInterface $navigation): ?array
    {
        if ($navigation->getQueryParameter('action') === 'logout') {
            return null;
        }

        if ($navigation->getQueryParameter(WalletService::APPLE_PASS_EXPIRED_QUERY_VAR) === '1') {
            return [
                'queryVar' => WalletService::APPLE_PASS_EXPIRED_QUERY_VAR,
                'text' => $this->wpService->__('The link to the Apple Wallet card has expired or has already been used.', 'municipio'),
            ];
        }

        if ($navigation->getQueryParameter(WalletService::APPLE_PASS_FAILED_QUERY_VAR) === '1') {
            return [
                'queryVar' => WalletService::APPLE_PASS_FAILED_QUERY_VAR,
                'text' => $this->wpService->__('The Apple Wallet card could not be created. Please try again.', 'municipio'),
            ];
        }

        return null;
    }

    private function formatDate(mixed $date): ?string
    {
        $time = is_string($date) ? strtotime($date) : null;
        return $time ? date(DateFormat::getDateFormat('date'), $time) : null;
    }

    private function getActions(MunicipioAuthNavigationInterface $navigation, bool $hasValidKulturkort = false): array
    {
        $actions = [];
        if (!empty($this->attributes['profileLink'] ?? '')) {
            $actions[] = ActionCreator::create(
                $this->wpService->__('Profile', 'municipio'),
                $this->attributes['profileLink'],
                'person'
            );
        }

        if (!empty($this->attributes['renewLink'] ?? '')) {
            $actions[] = ActionCreator::create(
                $hasValidKulturkort ? $this->wpService->__('Renew', 'municipio') : $this->wpService->__('Buy', 'municipio'),
                $this->attributes['renewLink'],
                'shopping_cart'
            );
        }

        $actions[] = ActionCreator::create(
            $this->wpService->__('Logout', 'municipio'),
            $navigation->getModifiedHomeUrl(addQueryArgs: ['action' => 'logout']),
            'logout'
        );

        return $actions;
    }

    /**
     * Calculates remaining whole calendar days until ticket expiry date.
     *
     * Returns null for invalid date input, and clamps expired tickets to 0 days.
     *
     * @param mixed $validUntil The ticket valid-until datetime string.
     * @return int|null Number of days left, or null when input is invalid.
     */
    private function calculateDaysLeft(mixed $validUntil): ?int
    {
        $expiryTimestamp = is_string($validUntil) ? strtotime($validUntil) : false;

        if ($expiryTimestamp === false) {
            return null;
        }

        $currentDate = (new \DateTimeImmutable())->setTime(0, 0, 0);
        $expiryDate = (new \DateTimeImmutable('@' . $expiryTimestamp))
            ->setTimezone($currentDate->getTimezone())
            ->setTime(0, 0, 0);

        $daysLeft = (int) $currentDate->diff($expiryDate)->format('%r%a');

        return max(0, $daysLeft);
    }
}
