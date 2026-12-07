<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;

/** Tests Google Wallet card configuration checks. */
class GoogleWalletCardConfigTest extends TestCase
{
    private string $certificateDirectory;

    /** Creates a temporary certificate directory with a template folder and a service-account key file with a real private key. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = WalletTestFiles::createTemporaryDirectory('google-wallet-card-config');
        mkdir($this->certificateDirectory . '/templates');
        file_put_contents($this->certificateDirectory . '/service-account.json', json_encode([
            'type' => 'service_account',
            'client_email' => 'wallet@example.com',
            'private_key' => WalletTestFiles::createSigningIdentity('')['privateKey'],
        ]));
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that an enabled card with a template directory, a valid class suffix and shared settings is configured. */
    public function testIsConfiguredWhenEnabledWithValidClassSuffix(): void
    {
        static::assertTrue($this->createCard(true, 'templates', 'kulturkortet')->hasConfiguration());
    }

    /** Verifies that a disabled card is not configured even when all settings are present. */
    public function testIsNotConfiguredWhenDisabled(): void
    {
        static::assertFalse($this->createCard(false, 'templates', 'kulturkortet')->hasConfiguration());
    }

    /** Verifies that a missing template directory prevents the card from being offered. */
    public function testIsNotConfiguredWithoutTemplateDirectory(): void
    {
        static::assertFalse($this->createCard(true, 'missing', 'kulturkortet')->hasConfiguration());
    }

    /** Verifies that a class suffix with unsupported characters is rejected. */
    public function testIsNotConfiguredWithInvalidClassSuffix(): void
    {
        static::assertFalse($this->createCard(true, 'templates', 'not valid!')->hasConfiguration());
    }

    /** Verifies that a class suffix with a trailing line break is rejected, because "$" in a regular expression also matches before a final line break. */
    public function testIsNotConfiguredWithClassSuffixEndingInLineBreak(): void
    {
        static::assertFalse($this->createCard(true, 'templates', "kulturkortet\n")->hasConfiguration());
    }

    /** Verifies that the issuer ID and the template directory are exposed. */
    public function testExposesSharedIssuerIdAndResolvedTemplateDirectory(): void
    {
        $card = $this->createCard(true, 'templates', 'kulturkortet');

        static::assertSame('123456789', $card->getIssuerId());
        static::assertSame($this->certificateDirectory . '/templates', $card->getTemplateDirectory());
    }

    /**
     * @param bool $enabled Whether the card is enabled.
     * @param string $templateDirectory Template directory relative to the certificate directory.
     * @param string $classSuffix Class suffix of the card.
     * @return GoogleWalletCardConfig A card using valid shared settings.
     */
    private function createCard(bool $enabled, string $templateDirectory, string $classSuffix): GoogleWalletCardConfig
    {
        return new GoogleWalletCardConfig(
            new GoogleWalletConfig($this->certificateDirectory, '123456789', 'service-account.json'),
            $enabled,
            $templateDirectory,
            $classSuffix,
        );
    }
}
