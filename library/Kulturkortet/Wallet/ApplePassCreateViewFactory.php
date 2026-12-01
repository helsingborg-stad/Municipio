<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use Municipio\Kulturkortet\MunicipioAuth\user\MunicipioAuthenticatedUserInterface;
use Municipio\Kulturkortet\MunicipioAuth\views\MunicipioAuthViewFactoryInterface;
use Municipio\Kulturkortet\Vitec\VitecServiceInterface;
use RuntimeException;

/**
 * Creates the Apple pass URL when an authenticated user asks for a pass.
 *
 * Only the authenticated state creates a pass. Every other state leaves the URL empty.
 */
class ApplePassCreateViewFactory implements MunicipioAuthViewFactoryInterface
{
    private ?string $applePassUrl = null;

    /**
     * @param VitecServiceInterface $vitecService Reads the user's active ticket.
     * @param WalletService $walletService Creates the one-time pass URL.
     */
    public function __construct(
        private VitecServiceInterface $vitecService,
        private WalletService $walletService,
    ) {}

    /** @return string|null The pass URL, or null when no pass could be created. */
    public function getApplePassUrl(): ?string
    {
        return $this->applePassUrl;
    }

    public function whenAuthenticated(MunicipioAuthenticatedUserInterface $user, MunicipioAuthNavigationInterface $navigation): string
    {
        $ticket = $this->vitecService->tryGetTicket($user->getSSN());
        if (!$ticket) {
            return '';
        }

        try {
            $this->applePassUrl = $this->walletService->createApplePassUrl($ticket, $navigation);
        } catch (RuntimeException $exception) {
            error_log('Unable to create Apple Wallet link: ' . $exception->getMessage());
        }

        return '';
    }

    public function whenAnonymous(string $loginUrl, MunicipioAuthNavigationInterface $navigation): string
    {
        return '';
    }

    public function whenLogOut(MunicipioAuthenticatedUserInterface $user, MunicipioAuthNavigationInterface $navigation, ?string $loginUrl = null): string
    {
        return '';
    }

    public function whenError(string $error, MunicipioAuthNavigationInterface $navigation, ?string $loginUrl = null): string
    {
        return '';
    }
}
