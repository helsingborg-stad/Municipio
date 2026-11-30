<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use RuntimeException;

/** Maps an active Vitec ticket to the Kulturkortet Google Wallet object template placeholders. */
class GoogleWalletPlaceholderFactory
{
    /**
     * Creates the placeholder replacements for the Kulturkortet Google Wallet object template.
     *
     * @param array $ticket Active Vitec ticket data.
     * @param string $barcode Ticket barcode, used as the card number.
     * @return array<string, string> Placeholder replacements keyed by placeholder.
     * @throws RuntimeException When the ticket has no usable expiration date.
     */
    public function create(array $ticket, string $barcode): array
    {
        $expirationDateTime = WalletDateFormatter::formatDateTime($ticket['validUntil'] ?? null);
        $expiryDate = WalletDateFormatter::formatDate($ticket['validUntil'] ?? null);
        if ($expirationDateTime === null || $expiryDate === null) {
            throw new RuntimeException('The ticket does not contain a valid expiration date.');
        }

        $firstName = is_string($ticket['firstname'] ?? null) ? trim($ticket['firstname']) : '';
        $lastName = is_string($ticket['lastname'] ?? null) ? trim($ticket['lastname']) : '';
        $fullName = trim($firstName . ' ' . $lastName);

        return [
            '{{kortnummer}}' => $barcode,
            '{{namn}}' => $fullName !== '' ? $fullName : 'Kulturkortet',
            '{{giltigtTom_ISO8601}}' => $expirationDateTime,
            '{{giltigtTom_datum}}' => $expiryDate,
        ];
    }
}
