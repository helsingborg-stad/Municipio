<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;

/** Creates the enabled Wallet-button URLs for the ticket view. */
class WalletButtonDataFactory
{
    /**
     * @param WalletService $appleWalletService Creates Apple pass links.
     * @param TicketGoogleWalletLinkFactory $googleWalletLinkFactory Creates Google Wallet links.
     */
    public function __construct(
        private WalletService $appleWalletService,
        private TicketGoogleWalletLinkFactory $googleWalletLinkFactory,
    ) {}

    /**
     * Builds Wallet button data for an active ticket.
     *
     * The Apple link points back to the ticket page. The pass is only created when the user clicks it.
     *
     * @param array $ticket Active Vitec ticket data.
     * @param MunicipioAuthNavigationInterface $navigation Builds the Apple pass request URL.
     * @return array<string, string> Available Wallet URLs keyed by provider.
     */
    public function create(array $ticket, MunicipioAuthNavigationInterface $navigation): array
    {
        $wallet = [];
        if ($this->appleWalletService->isApplePassAvailable($ticket)) {
            $wallet['apple'] = $navigation->getModifiedHomeUrl(
                removeQueryArgs: [WalletService::APPLE_PASS_EXPIRED_QUERY_VAR, WalletService::APPLE_PASS_FAILED_QUERY_VAR],
                addQueryArgs: [WalletService::APPLE_PASS_CREATE_QUERY_VAR => '1'],
            );
        }

        try {
            $googleWalletLink = $this->googleWalletLinkFactory->createLink($ticket);
            if ($googleWalletLink !== null) {
                $wallet['google'] = $googleWalletLink;
            }
        } catch (\Exception $exception) {
            error_log('Unable to create Google Wallet link: ' . $exception->getMessage());
        }

        return $wallet;
    }
}
