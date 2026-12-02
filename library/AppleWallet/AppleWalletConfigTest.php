<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use PHPUnit\Framework\TestCase;

/** Tests Apple Wallet shared configuration checks. */
class AppleWalletConfigTest extends TestCase
{
    /** Verifies that an existing certificate directory and WWDR certificate are configured. */
    public function testIsConfiguredWithExistingCertificates(): void
    {
        // Any existing file or directory satisfies the checks, so this test file stands in for the certificates.
        static::assertTrue((new AppleWalletConfig(__DIR__, basename(__FILE__)))->hasConfiguration());
    }

    /** Verifies that the WWDR certificate path is resolved inside the certificate directory. */
    public function testResolvesWwdrCertificateInsideCertificateDirectory(): void
    {
        static::assertSame(__DIR__ . '/wwdr.pem', (new AppleWalletConfig(__DIR__, 'wwdr.pem'))->getWwdrCertificatePath());
    }

    /** Verifies that a path cannot leave the certificate directory with parent directory segments. */
    public function testDoesNotResolveWwdrCertificateOutsideCertificateDirectory(): void
    {
        static::assertSame('', (new AppleWalletConfig(__DIR__, '../wwdr.pem'))->getWwdrCertificatePath());
        static::assertSame('', (new AppleWalletConfig(__DIR__, 'certificates/../../wwdr.pem'))->getWwdrCertificatePath());
    }

    /** Verifies that a missing certificate directory prevents signing. */
    public function testIsNotConfiguredWithoutCertificateDirectory(): void
    {
        static::assertFalse((new AppleWalletConfig('/missing/directory', basename(__FILE__)))->hasConfiguration());
    }

    /** Verifies that a missing WWDR certificate prevents signing. */
    public function testIsNotConfiguredWithoutWwdrCertificate(): void
    {
        static::assertFalse((new AppleWalletConfig(__DIR__, 'missing.pem'))->hasConfiguration());
    }
}
