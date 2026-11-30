<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use Firebase\JWT\JWT;
use RuntimeException;

/** Creates signed Google Wallet save links for generic objects of a card's class. */
class GoogleWalletLinkFactory
{
    /**
     * @param GoogleWalletCardConfig $config Wallet card settings.
     * @param GoogleWalletObjectFactory $objectFactory Creates the generic object fields from the card's templates.
     */
    public function __construct(
        private GoogleWalletCardConfig $config,
        private GoogleWalletObjectFactory $objectFactory,
    ) {}

    /**
     * Creates a Google Wallet save link when the card is enabled and configured.
     *
     * @param string $objectSuffix Suffix appended to the issuer ID to identify the object.
     * @param array<string, string> $placeholders Placeholder replacements keyed by placeholder.
     * @return string|null The Google Wallet save URL, or null when unavailable.
     * @throws RuntimeException When the object template cannot be loaded.
     */
    public function createLink(string $objectSuffix, array $placeholders): ?string
    {
        if (!$this->config->hasConfiguration()) {
            return null;
        }

        $issuerId = $this->config->getIssuerId();
        $payload = [
            'iss' => $this->config->getServiceAccountEmail(),
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => time(),
            'payload' => [
                'genericObjects' => [[
                    'id' => $issuerId . '.' . $objectSuffix,
                    'classId' => $issuerId . '.' . $this->config->getClassSuffix(),
                    'state' => 'ACTIVE',
                    ...$this->objectFactory->create($placeholders),
                ]],
            ],
        ];
        $token = JWT::encode($payload, $this->config->getServiceAccountPrivateKey(), 'RS256');

        return 'https://pay.google.com/gp/v/save/' . $token;
    }
}
