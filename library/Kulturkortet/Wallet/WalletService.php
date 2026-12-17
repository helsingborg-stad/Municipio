<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\AppleWallet\ApplePassCardConfig;
use Municipio\AppleWallet\ApplePassDataStore;
use Municipio\Kulturkortet\MunicipioAuth\navigation\MunicipioAuthNavigationInterface;
use RuntimeException;

/** Creates short-lived Apple pass URLs. */
class WalletService
{
    public const APPLE_PASS_QUERY_VAR = 'kulturkortet_apple_pass';
    public const APPLE_PASS_CREATE_QUERY_VAR = 'kulturkortet_apple_pass_create';
    public const APPLE_PASS_EXPIRED_QUERY_VAR = 'kulturkortet_apple_pass_expired';
    public const APPLE_PASS_FAILED_QUERY_VAR = 'kulturkortet_apple_pass_failed';
    public const APPLE_PASS_TRANSIENT_PREFIX = 'kulturkortet_apple_pass_';
    private const TOKEN_EXPIRATION = 300;

    /**
     * @param ApplePassCardConfig $config Apple Wallet settings of the pass card.
     * @param ApplePassDataStore $applePassDataStore Stores temporary pass data behind one-time tokens.
     */
    public function __construct(
        private ApplePassCardConfig $config,
        private ApplePassDataStore $applePassDataStore,
    ) {}

    /**
     * Checks whether an Apple pass can be created for a ticket.
     *
     * @param array $ticket Active Vitec ticket data.
     * @return bool Whether Apple Wallet is configured and the ticket has a barcode and a valid expiration date.
     */
    public function isApplePassAvailable(array $ticket): bool
    {
        return $this->config->hasConfiguration()
            && $this->getBarcode($ticket) !== null
            && WalletDateFormatter::formatDateTime($ticket['validUntil'] ?? null) !== null;
    }

    /**
     * Creates a one-time URL for an Apple pass. It is called when the user asks for the pass, so page views store no token.
     *
     * @param array $ticket Active Vitec ticket data.
     * @param MunicipioAuthNavigationInterface $navigation Builds the current-page URL.
     * @return string|null The pass URL, or null when Apple Wallet is unavailable for the ticket.
     * @throws RuntimeException When the temporary pass data cannot be stored.
     */
    public function createApplePassUrl(array $ticket, MunicipioAuthNavigationInterface $navigation): ?string
    {
        $barcode = $this->getBarcode($ticket);
        if ($barcode === null || !$this->isApplePassAvailable($ticket)) {
            return null;
        }

        $token = $this->applePassDataStore->store([
            'firstname' => is_string($ticket['firstname'] ?? null) ? $ticket['firstname'] : '',
            'lastname' => is_string($ticket['lastname'] ?? null) ? $ticket['lastname'] : '',
            'validUntil' => is_string($ticket['validUntil'] ?? null) ? $ticket['validUntil'] : '',
            'barcode' => $barcode,
        ], self::TOKEN_EXPIRATION);

        return $navigation->getModifiedHomeUrl(
            removeQueryArgs: [self::APPLE_PASS_CREATE_QUERY_VAR, self::APPLE_PASS_EXPIRED_QUERY_VAR, self::APPLE_PASS_FAILED_QUERY_VAR],
            addQueryArgs: [self::APPLE_PASS_QUERY_VAR => $token],
        );
    }

    /**
     * Returns the ticket barcode.
     *
     * @param array $ticket Active Vitec ticket data.
     * @return string|null The barcode, or null when the ticket has none.
     */
    private function getBarcode(array $ticket): ?string
    {
        $barcode = $ticket['barcode'] ?? null;

        return is_string($barcode) && $barcode !== '' ? $barcode : null;
    }
}
