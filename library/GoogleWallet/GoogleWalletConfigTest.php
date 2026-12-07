<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;

/** Tests Google Wallet shared configuration checks. */
class GoogleWalletConfigTest extends TestCase
{
    private string $certificateDirectory;
    private string $privateKey;

    /** Creates a temporary certificate directory containing a service-account key file with a real private key. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = WalletTestFiles::createTemporaryDirectory('google-wallet-config');
        $this->privateKey = WalletTestFiles::createSigningIdentity('')['privateKey'];
        $this->writeServiceAccountKeyFile([
            'type' => 'service_account',
            'client_email' => 'wallet@example.com',
            'private_key' => $this->privateKey,
        ]);
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that the service-account email and private key are read from the key file, and that complete settings are accepted. */
    public function testReadsServiceAccountFromKeyFileAndIsConfigured(): void
    {
        $config = $this->createConfig('service-account.json');

        static::assertSame('wallet@example.com', $config->getServiceAccountEmail());
        static::assertSame($this->privateKey, $config->getServiceAccountPrivateKey());
        static::assertTrue($config->hasConfiguration());
    }

    /** Verifies that a non-numeric issuer ID is rejected. */
    public function testIsNotConfiguredWithInvalidIssuerId(): void
    {
        $config = new GoogleWalletConfig($this->certificateDirectory, 'not-a-number', 'service-account.json');

        static::assertFalse($config->hasConfiguration());
    }

    /** Verifies that a key file without a service-account email is rejected. */
    public function testIsNotConfiguredWithoutServiceAccountEmail(): void
    {
        $this->writeServiceAccountKeyFile(['type' => 'service_account', 'private_key' => $this->privateKey]);

        $config = $this->createConfig('service-account.json');

        static::assertFalse($config->hasConfiguration());
        static::assertSame('', $config->getServiceAccountEmail());
    }

    /** Verifies that a key file that is not a service-account key is rejected, even when it has an email and a private key. */
    public function testIsNotConfiguredWithoutServiceAccountType(): void
    {
        $this->writeServiceAccountKeyFile(['type' => 'authorized_user', 'client_email' => 'wallet@example.com', 'private_key' => $this->privateKey]);

        static::assertFalse($this->createConfig('service-account.json')->hasConfiguration());
    }

    /** Verifies that a missing key file is rejected without an email or a key. */
    public function testIsNotConfiguredWhenKeyFileIsMissing(): void
    {
        $config = $this->createConfig('missing.json');

        static::assertFalse($config->hasConfiguration());
        static::assertSame('', $config->getServiceAccountEmail());
        static::assertSame('', $config->getServiceAccountPrivateKey());
    }

    /** Verifies that a key file that is not JSON, or that has a private key OpenSSL cannot load, is rejected. */
    public function testIsNotConfiguredWithInvalidKeyFile(): void
    {
        file_put_contents($this->certificateDirectory . '/service-account.json', 'not json');
        static::assertFalse($this->createConfig('service-account.json')->hasConfiguration());

        $this->writeServiceAccountKeyFile(['type' => 'service_account', 'client_email' => 'wallet@example.com', 'private_key' => 'not a key']);
        static::assertFalse($this->createConfig('service-account.json')->hasConfiguration());
    }

    /** Verifies that no path is resolved when the certificate directory is not set. */
    public function testResolvesNothingWithoutCertificateDirectory(): void
    {
        static::assertSame('', (new GoogleWalletConfig('', '123456789', 'service-account.json'))->resolvePath('service-account.json'));
    }

    /** Verifies that a path cannot leave the certificate directory with parent directory segments. */
    public function testResolvesNothingOutsideCertificateDirectory(): void
    {
        $outsideDirectory = WalletTestFiles::createTemporaryDirectory('google-wallet-outside');
        try {
            file_put_contents($outsideDirectory . '/service-account.json', '{}');
            $relativePath = '../' . basename($outsideDirectory) . '/service-account.json';

            static::assertSame('', (new GoogleWalletConfig($this->certificateDirectory, '123456789', $relativePath))->resolvePath($relativePath));
        } finally {
            WalletTestFiles::removeDirectory($outsideDirectory);
        }
    }

    /**
     * @param string $serviceAccountKeyFile Key file path relative to the certificate directory.
     * @return GoogleWalletConfig Shared settings using the temporary certificate directory.
     */
    private function createConfig(string $serviceAccountKeyFile): GoogleWalletConfig
    {
        return new GoogleWalletConfig($this->certificateDirectory, '123456789', $serviceAccountKeyFile);
    }

    /**
     * @param array<string, string> $keyFile Values of the service-account JSON key file.
     */
    private function writeServiceAccountKeyFile(array $keyFile): void
    {
        file_put_contents($this->certificateDirectory . '/service-account.json', json_encode($keyFile));
    }
}
