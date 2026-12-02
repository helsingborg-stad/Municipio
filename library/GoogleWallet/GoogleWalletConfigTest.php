<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use PHPUnit\Framework\TestCase;

/** Tests Google Wallet shared configuration checks. */
class GoogleWalletConfigTest extends TestCase
{
    private const PRIVATE_KEY = "-----BEGIN PRIVATE KEY-----\nabc\n-----END PRIVATE KEY-----\n";

    private string $certificateDirectory;

    /** Creates a temporary certificate directory containing a service-account key file. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = sys_get_temp_dir() . '/google-wallet-certificates-' . bin2hex(random_bytes(8));
        mkdir($this->certificateDirectory, 0o700);
        $this->writeServiceAccountKeyFile(['client_email' => 'wallet@example.com', 'private_key' => self::PRIVATE_KEY]);
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        $files = glob($this->certificateDirectory . '/*');
        foreach (is_array($files) ? $files : [] as $path) {
            unlink($path);
        }
        rmdir($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that the service-account email and private key are read from the key file, and that complete settings are accepted. */
    public function testReadsServiceAccountFromKeyFileAndIsConfigured(): void
    {
        $config = $this->createConfig('service-account.json');

        static::assertSame('wallet@example.com', $config->getServiceAccountEmail());
        static::assertSame(self::PRIVATE_KEY, $config->getServiceAccountPrivateKey());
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
        $this->writeServiceAccountKeyFile(['private_key' => self::PRIVATE_KEY]);

        $config = $this->createConfig('service-account.json');

        static::assertFalse($config->hasConfiguration());
        static::assertSame('', $config->getServiceAccountEmail());
    }

    /** Verifies that a missing key file is rejected without an email or a key. */
    public function testIsNotConfiguredWhenKeyFileIsMissing(): void
    {
        $config = $this->createConfig('missing.json');

        static::assertFalse($config->hasConfiguration());
        static::assertSame('', $config->getServiceAccountEmail());
        static::assertSame('', $config->getServiceAccountPrivateKey());
    }

    /** Verifies that a key file that is not JSON, or that has no PEM private key, is rejected. */
    public function testIsNotConfiguredWithInvalidKeyFile(): void
    {
        file_put_contents($this->certificateDirectory . '/service-account.json', 'not json');
        static::assertFalse($this->createConfig('service-account.json')->hasConfiguration());

        $this->writeServiceAccountKeyFile(['client_email' => 'wallet@example.com', 'private_key' => 'not a key']);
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
        static::assertSame('', (new GoogleWalletConfig(__DIR__, '123456789', 'service-account.json'))->resolvePath('../service-account.json'));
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
