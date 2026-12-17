<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use FilesystemIterator;
use Municipio\AppleWallet\ApplePassCardConfig;
use Municipio\AppleWallet\ApplePassGenerator;
use Municipio\AppleWallet\ApplePassTemplateLoader;
use Municipio\AppleWallet\AppleWalletConfig;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/** Tests signed Apple Wallet pass generation for Kulturkortet tickets. */
class TicketApplePassGeneratorTest extends TestCase
{
    private string $temporaryDirectory;

    /** Creates isolated files for generated pass artifacts and a pass template. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryDirectory = sys_get_temp_dir() . '/kulturkortet-test-' . bin2hex(random_bytes(8));
        mkdir($this->temporaryDirectory, 0o700);
        $this->createTemplateFixture();
    }

    /** Removes test certificate, template and archive files. */
    protected function tearDown(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->temporaryDirectory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $path) {
            $path->isDir() ? rmdir($path->getPathname()) : unlink($path->getPathname());
        }
        rmdir($this->temporaryDirectory);
        parent::tearDown();
    }

    /** Verifies that the archive contains ticket data, a manifest, and a DER signature. */
    public function testGeneratesZipPassWithTicketAndSignatureFiles(): void
    {
        $paths = $this->createSigningFiles();
        $config = $this->createCardConfig($paths);

        $contents = $this->createGenerator($config)->generate([
            'id' => 'ticket-1',
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'validFrom' => '2030-01-01',
            'validUntil' => '2030-12-31',
            'barcode' => 'ticket-barcode',
        ]);

        $archivePath = $this->temporaryDirectory . '/result.pkpass';
        file_put_contents($archivePath, $contents);
        $archive = new ZipArchive();
        static::assertTrue($archive->open($archivePath));
        $pass = json_decode($archive->getFromName('pass.json'), true, flags: JSON_THROW_ON_ERROR);
        $manifest = json_decode($archive->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $signature = $archive->getFromName('signature');
        static::assertIsString($signature);

        static::assertSame('pass.example.kulturkortet', $pass['passTypeIdentifier']);
        static::assertSame('ticket-barcode', $pass['barcodes'][0]['message']);
        static::assertSame('Ada Lovelace', $pass['storeCard']['auxiliaryFields'][0]['value']);
        static::assertSame("\x30", $signature[0]);
        static::assertContains('strip@2x.png', $this->getArchiveNames($archive));
        static::assertContains('logo@3x.png', $this->getArchiveNames($archive));
        static::assertArrayHasKey('icon.png', $manifest);
        static::assertArrayHasKey('signature', array_fill_keys($this->getArchiveNames($archive), true));
        static::assertArrayHasKey('pass.json', $manifest);
        static::assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $manifest['pass.json']);
        $archive->close();
    }

    /** Verifies that malformed ticket data is rejected before signing. */
    public function testRejectsTicketsWithoutBarcode(): void
    {
        $config = $this->createCardConfig($this->createSigningFiles());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The ticket does not contain a barcode.');

        $this->createGenerator($config)->generate([]);
    }

    /**
     * @param array<string, string> $paths Temporary signing fixture paths.
     * @return ApplePassCardConfig Card settings using the temporary certificates and template.
     */
    private function createCardConfig(array $paths): ApplePassCardConfig
    {
        $shared = new AppleWalletConfig($this->temporaryDirectory, basename($paths['wwdr']));

        return new ApplePassCardConfig($shared, true, 'templates', basename($paths['certificate']), 'passphrase');
    }

    /**
     * @param ApplePassCardConfig $config Apple Wallet settings of the card.
     * @return TicketApplePassGenerator A generator using the card's template directory.
     */
    private function createGenerator(ApplePassCardConfig $config): TicketApplePassGenerator
    {
        return new TicketApplePassGenerator(
            new ApplePassPlaceholderFactory(),
            new ApplePassGenerator($config, new ApplePassTemplateLoader($config->getTemplateDirectory())),
        );
    }

    /** Creates a minimal pass template with the placeholders that the ticket mapping fills. */
    private function createTemplateFixture(): void
    {
        $template = $this->temporaryDirectory . '/templates';
        mkdir($template, 0o700, true);
        file_put_contents($template . '/pass.json', json_encode([
            'formatVersion' => 1,
            'passTypeIdentifier' => 'pass.example.kulturkortet',
            'teamIdentifier' => 'TEAM12345',
            'serialNumber' => '{{kortnummer}}',
            'expirationDate' => '{{giltigtTom_ISO8601}}',
            'barcodes' => [['message' => '{{kortnummer}}', 'format' => 'PKBarcodeFormatQR']],
            'storeCard' => ['auxiliaryFields' => [['key' => 'namn', 'label' => 'NAMN', 'value' => '{{fornamn}} {{efternamn}}']]],
        ], JSON_THROW_ON_ERROR));
        foreach (['icon.png', 'logo@3x.png', 'strip@2x.png'] as $image) {
            file_put_contents($template . '/' . $image, 'image');
        }
    }

    /** @return array<string, string> Temporary signing fixture paths. */
    private function createSigningFiles(): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        static::assertNotFalse($key);
        $request = openssl_csr_new(['commonName' => 'Wallet Test'], $key);
        static::assertNotFalse($request);
        $certificate = openssl_csr_sign($request, null, $key, 365);
        static::assertNotFalse($certificate);
        static::assertTrue(openssl_pkcs12_export($certificate, $p12, $key, 'passphrase'));
        static::assertTrue(openssl_x509_export($certificate, $pemCertificate));

        $certificatePath = $this->temporaryDirectory . '/certificate.p12';
        $wwdrPath = $this->temporaryDirectory . '/wwdr.pem';
        file_put_contents($certificatePath, $p12);
        file_put_contents($wwdrPath, $pemCertificate);

        return [
            'certificate' => $certificatePath,
            'wwdr' => $wwdrPath,
        ];
    }

    /**
     * @param ZipArchive $archive Open pass archive.
     * @return string[] Archive member names.
     */
    private function getArchiveNames(ZipArchive $archive): array
    {
        $names = [];
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $name = $archive->getNameIndex($index);
            if (is_string($name)) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
