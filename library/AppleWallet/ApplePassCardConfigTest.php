<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use PHPUnit\Framework\TestCase;

/** Tests Apple Wallet pass card configuration checks and path resolution. */
class ApplePassCardConfigTest extends TestCase
{
    /** Verifies that the certificate path is resolved against the certificate directory. */
    public function testResolvesCertificateRelativeToCertificateDirectory(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, 'AppleWallet', 'AppleWallet/signing.p12', 'secret');

        static::assertSame(__DIR__ . '/signing.p12', $card->getCertificatePath());
    }

    /** Verifies that the template directory and the WWDR certificate are resolved against the certificate directory. */
    public function testResolvesTemplateDirectoryAndSharedWwdrCertificate(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, 'AppleWallet', 'AppleWallet/signing.p12', '');

        static::assertSame(__DIR__, $card->getTemplateDirectory());
        static::assertSame(__FILE__, $card->getWwdrCertificatePath());
    }

    /** Verifies that an enabled card with a template directory and a readable certificate is configured. */
    public function testIsConfiguredWhenEnabledWithReadableCertificate(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, 'AppleWallet', 'AppleWallet/' . basename(__FILE__), '');

        static::assertTrue($card->hasConfiguration());
    }

    /** Verifies that a disabled card is not configured even when all settings are present. */
    public function testIsNotConfiguredWhenDisabled(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), false, 'AppleWallet', 'AppleWallet/' . basename(__FILE__), '');

        static::assertFalse($card->hasConfiguration());
    }

    /** Verifies that a missing template directory prevents the card from being offered. */
    public function testIsNotConfiguredWithoutTemplateDirectory(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, 'Missing', 'AppleWallet/' . basename(__FILE__), '');

        static::assertFalse($card->hasConfiguration());
    }

    /** Verifies that an empty template path prevents the card from being offered. */
    public function testIsNotConfiguredWithEmptyTemplateDirectory(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, '', 'AppleWallet/' . basename(__FILE__), '');

        static::assertFalse($card->hasConfiguration());
    }

    /** Verifies that a missing certificate file prevents signing. */
    public function testIsNotConfiguredWithoutCertificateFile(): void
    {
        $card = new ApplePassCardConfig($this->createSharedConfig(), true, 'AppleWallet', 'AppleWallet/missing.p12', '');

        static::assertFalse($card->hasConfiguration());
    }

    /** Verifies that a card is not configured when the shared settings are missing. */
    public function testIsNotConfiguredWithoutSharedSettings(): void
    {
        $shared = new AppleWalletConfig('/missing/directory', 'AppleWallet/' . basename(__FILE__));
        $card = new ApplePassCardConfig($shared, true, 'AppleWallet', 'AppleWallet/' . basename(__FILE__), '');

        static::assertFalse($card->hasConfiguration());
    }

    /**
     * Creates shared settings whose certificate directory is the "library" folder, so that the paths used by these
     * tests are relative to it.
     *
     * @return AppleWalletConfig Shared settings whose WWDR certificate exists.
     */
    private function createSharedConfig(): AppleWalletConfig
    {
        return new AppleWalletConfig(dirname(__DIR__), 'AppleWallet/' . basename(__FILE__));
    }
}
