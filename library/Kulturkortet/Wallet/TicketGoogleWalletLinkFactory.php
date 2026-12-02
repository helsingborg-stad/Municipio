<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\GoogleWallet\GoogleWalletLinkFactory;

/** Creates Kulturkortet Google Wallet save links for active Vitec tickets. */
class TicketGoogleWalletLinkFactory
{
    /**
     * @param GoogleWalletLinkFactory $googleWalletLinkFactory Creates signed Google Wallet save links.
     * @param GoogleWalletPlaceholderFactory $placeholderFactory Maps tickets to object template placeholders.
     */
    public function __construct(
        private GoogleWalletLinkFactory $googleWalletLinkFactory,
        private GoogleWalletPlaceholderFactory $placeholderFactory,
    ) {}

    /**
     * Creates a Google Wallet link for a ticket when the integration is enabled and configured.
     *
     * @param array $ticket Active Vitec ticket data.
     * @return string|null The Google Wallet save URL, or null when unavailable.
     * @throws \RuntimeException When the ticket has no usable expiration date.
     */
    public function createLink(array $ticket): ?string
    {
        $barcode = $ticket['barcode'] ?? null;
        if (!is_string($barcode) || $barcode === '') {
            return null;
        }

        $ticketId = $ticket['id'] ?? null;
        $validUntil = $ticket['validUntil'] ?? null;
        // A renewed card keeps its id and barcode but gets a new expiry date, so the expiry date is part of the object id.
        // Google does not update an existing object from a save link, so a renewal needs a new object.
        $objectSuffix = substr(hash('sha256', implode("\0", [
            is_scalar($ticketId) ? (string) $ticketId : '',
            $barcode,
            is_scalar($validUntil) ? (string) $validUntil : '',
        ])), 0, 40);

        return $this->googleWalletLinkFactory->createLink(
            $objectSuffix,
            $this->placeholderFactory->create($ticket, $barcode),
        );
    }
}
