<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/** Tests Apple Wallet pass card configuration checks and path resolution. */
class ApplePassCardConfigTest extends TestCase
{
    private const TEMPLATE_DIRECTORY = 'AppleWallet';
    private const PASS_JSON_FILE = 'AppleWallet/pass.json';
    private const CERTIFICATE_FILE = 'AppleWallet/signing.p12';
    private const WWDR_CERTIFICATE_FILE = 'wwdr.pem';

    private string $certificateDirectory;

    protected function setUp(): void
    {
        $this->certificateDirectory = (string) realpath(sys_get_temp_dir()) . '/municipio-apple-pass-card-config-' . uniqid();

        mkdir($this->certificateDirectory . '/' . self::TEMPLATE_DIRECTORY, 0o777, true);
        touch($this->certificateDirectory . '/' . self::PASS_JSON_FILE);
        touch($this->certificateDirectory . '/' . self::CERTIFICATE_FILE);
        touch($this->certificateDirectory . '/' . self::WWDR_CERTIFICATE_FILE);
    }

    protected function tearDown(): void
    {
        foreach ([self::PASS_JSON_FILE, self::CERTIFICATE_FILE, self::WWDR_CERTIFICATE_FILE] as $file) {
            if (!is_file($this->certificateDirectory . '/' . $file)) {
                continue;
            }

            unlink($this->certificateDirectory . '/' . $file);
        }

        rmdir($this->certificateDirectory . '/' . self::TEMPLATE_DIRECTORY);
        rmdir($this->certificateDirectory);
    }

    #[TestDox('resolves the certificate path relative to the certificate directory')]
    public function testResolvesCertificateRelativeToCertificateDirectory(): void
    {
        static::assertSame($this->certificateDirectory . '/' . self::CERTIFICATE_FILE, $this->createCard()->getCertificatePath());
    }

    #[TestDox('resolves the template directory and the shared WWDR certificate relative to the certificate directory')]
    public function testResolvesTemplateDirectoryAndSharedWwdrCertificate(): void
    {
        $card = $this->createCard();

        static::assertSame($this->certificateDirectory . '/' . self::TEMPLATE_DIRECTORY, $card->getTemplateDirectory());
        static::assertSame($this->certificateDirectory . '/' . self::WWDR_CERTIFICATE_FILE, $card->getWwdrCertificatePath());
    }

    #[TestDox('is configured when enabled with a pass.json template and a readable certificate')]
    public function testIsConfiguredWhenEnabledWithReadableCertificate(): void
    {
        static::assertTrue($this->createCard()->hasConfiguration());
    }

    #[TestDox('is not configured when $_dataName')]
    #[DataProvider('incompleteCardProvider')]
    public function testIsNotConfiguredWhenCardSettingsAreIncomplete(
        bool $enabled,
        string $templateDirectory,
        string $certificateFile,
        bool $hasPassJson,
    ): void {
        if (!$hasPassJson) {
            unlink($this->certificateDirectory . '/' . self::PASS_JSON_FILE);
        }

        static::assertFalse($this->createCard($enabled, $templateDirectory, $certificateFile)->hasConfiguration());
    }

    /** @return array<string, array{bool, string, string, bool}> */
    public static function incompleteCardProvider(): array
    {
        return [
            'disabled, even when all settings are present' => [false, self::TEMPLATE_DIRECTORY, self::CERTIFICATE_FILE, true],
            'the template directory is missing' => [true, 'Missing', self::CERTIFICATE_FILE, true],
            'the template directory is empty' => [true, '', self::CERTIFICATE_FILE, true],
            'the template directory has no pass.json' => [true, self::TEMPLATE_DIRECTORY, self::CERTIFICATE_FILE, false],
            'the certificate file is missing' => [true, self::TEMPLATE_DIRECTORY, 'AppleWallet/missing.p12', true],
        ];
    }

    #[TestDox('is not configured when the shared settings are missing')]
    public function testIsNotConfiguredWithoutSharedSettings(): void
    {
        $shared = new AppleWalletConfig('/missing/directory', self::WWDR_CERTIFICATE_FILE);
        $card = new ApplePassCardConfig($shared, true, self::TEMPLATE_DIRECTORY, self::CERTIFICATE_FILE, '');

        static::assertFalse($card->hasConfiguration());
    }

    /** Creates a pass card whose paths point into the temporary certificate directory by default. */
    private function createCard(
        bool $enabled = true,
        string $templateDirectory = self::TEMPLATE_DIRECTORY,
        string $certificateFile = self::CERTIFICATE_FILE,
    ): ApplePassCardConfig {
        return new ApplePassCardConfig(
            new AppleWalletConfig($this->certificateDirectory, self::WWDR_CERTIFICATE_FILE),
            $enabled,
            $templateDirectory,
            $certificateFile,
            '',
        );
    }
}
