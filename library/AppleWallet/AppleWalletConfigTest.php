<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;

/** Tests Apple Wallet shared configuration checks. */
class AppleWalletConfigTest extends TestCase
{
    private const WWDR_CERTIFICATE_FILE = 'wwdr.pem';

    private string $certificateDirectory;

    /** Creates a temporary certificate directory with a WWDR certificate. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = WalletTestFiles::createTemporaryDirectory('apple-wallet-config');
        file_put_contents($this->certificateDirectory . '/' . self::WWDR_CERTIFICATE_FILE, 'wwdr');
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that an existing certificate directory and WWDR certificate are configured. */
    public function testIsConfiguredWithExistingCertificates(): void
    {
        static::assertTrue((new AppleWalletConfig($this->certificateDirectory, self::WWDR_CERTIFICATE_FILE))->hasConfiguration());
    }

    /** Verifies that the WWDR certificate path is resolved inside the certificate directory. */
    public function testResolvesWwdrCertificateInsideCertificateDirectory(): void
    {
        static::assertSame(
            $this->certificateDirectory . '/' . self::WWDR_CERTIFICATE_FILE,
            (new AppleWalletConfig($this->certificateDirectory, self::WWDR_CERTIFICATE_FILE))->getWwdrCertificatePath(),
        );
    }

    /** Verifies that a path cannot leave the certificate directory, neither with parent directory segments nor with a symbolic link. */
    public function testDoesNotResolveWwdrCertificateOutsideCertificateDirectory(): void
    {
        $outsideDirectory = WalletTestFiles::createTemporaryDirectory('apple-wallet-outside');
        try {
            file_put_contents($outsideDirectory . '/outside.pem', 'outside');
            symlink($outsideDirectory . '/outside.pem', $this->certificateDirectory . '/link.pem');
            $parentRelativePath = '../' . basename($outsideDirectory) . '/outside.pem';

            static::assertSame('', (new AppleWalletConfig($this->certificateDirectory, $parentRelativePath))->getWwdrCertificatePath());
            static::assertSame('', (new AppleWalletConfig($this->certificateDirectory, 'link.pem'))->getWwdrCertificatePath());
        } finally {
            WalletTestFiles::removeDirectory($outsideDirectory);
        }
    }

    /** Verifies that a missing certificate directory prevents signing. */
    public function testIsNotConfiguredWithoutCertificateDirectory(): void
    {
        static::assertFalse((new AppleWalletConfig('/missing/directory', self::WWDR_CERTIFICATE_FILE))->hasConfiguration());
    }

    /** Verifies that a missing WWDR certificate prevents signing. */
    public function testIsNotConfiguredWithoutWwdrCertificate(): void
    {
        static::assertFalse((new AppleWalletConfig($this->certificateDirectory, 'missing.pem'))->hasConfiguration());
    }
}
