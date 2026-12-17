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
        $expirationDate = WalletDateFormatter::formatDate($ticket['validUntil'] ?? null);
        if ($expirationDateTime === null || $expirationDate === null) {
            throw new RuntimeException('The ticket does not contain a valid expiration date.');
        }

        return [
            '{{kortnummer}}' => $barcode,
            '{{fornamn}}' => $this->getTicketString($ticket, 'firstname'),
            '{{efternamn}}' => $this->getTicketString($ticket, 'lastname'),
            '{{giltigtTom_ISO8601}}' => $expirationDateTime,
            '{{giltigtTom_AAAA-MM-DD}}' => $expirationDate,
        ];
    }

    /**
     * Returns a trimmed string ticket value, or an empty string when it is missing.
     *
     * @param array $ticket Active Vitec ticket data.
     * @param string $key Ticket key.
     * @return string The trimmed value.
     */
    private function getTicketString(array $ticket, string $key): string
    {
        return is_string($ticket[$key] ?? null) ? trim($ticket[$key]) : '';
    }
}
