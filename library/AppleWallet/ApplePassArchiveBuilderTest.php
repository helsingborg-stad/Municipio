<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Signer test double that returns a fixed signature and records the manifest it was asked to sign. */
class RecordingApplePassSigner extends ApplePassSigner
{
    public ?string $signedManifest = null;

    /** Creates the test double with an empty signing configuration, since signing is replaced. */
    public function __construct()
    {
        parent::__construct(new ApplePassCardConfig(new AppleWalletConfig('', ''), false, '', '', ''));
    }

    /** Records the manifest that is on disk when it is signed. */
    public function sign(string $manifestPath, string $workingDirectory): string
    {
        $this->signedManifest = (string) file_get_contents($manifestPath);

        return 'signature-bytes';
    }
}

/** Tests packaging of Apple Wallet pass files into a .pkpass archive. */
class ApplePassArchiveBuilderTest extends TestCase
{
    private string $workingDirectory;

    /** Creates a private working directory for the builder. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->workingDirectory = WalletTestFiles::createTemporaryDirectory('apple-archive-builder');
    }

    /** Removes the working directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->workingDirectory);
        parent::tearDown();
    }

    /** Verifies that the archive contains the pass, its images, the manifest and the signature, and that the manifest lists the hash of every file. */
    public function testArchivesPassImagesManifestAndSignature(): void
    {
        $signer = new RecordingApplePassSigner();

        $files = WalletTestFiles::readZipEntries((new ApplePassArchiveBuilder($signer))->build(
            ['serialNumber' => 'card-1'],
            ['icon.png' => 'icon-bytes', 'logo@2x.png' => 'logo-bytes'],
            $this->workingDirectory,
        ));

        static::assertSame(['icon.png', 'logo@2x.png', 'manifest.json', 'pass.json', 'signature'], array_keys($files));
        static::assertSame('icon-bytes', $files['icon.png']);
        static::assertSame('signature-bytes', $files['signature']);
        static::assertSame(['serialNumber' => 'card-1'], json_decode($files['pass.json'], true));
        static::assertSame(
            [
                'pass.json' => '392a48bcea074bb3eca578a00458e0907d7464ac',
                'icon.png' => '6d6e6f63f8d82bec73c3306e0e10a8fdbcb1ddbf',
                'logo@2x.png' => '1d29c06d253d38e27e3831a27ff2640375d75d94',
            ],
            json_decode($files['manifest.json'], true),
        );
        static::assertSame($files['manifest.json'], $signer->signedManifest, 'The signer must sign the same manifest that is archived.');
    }

    /** Verifies that only the manifest and the archive are written to the working directory, because the signer needs the manifest as a file. */
    public function testWritesOnlyManifestAndArchiveToWorkingDirectory(): void
    {
        (new ApplePassArchiveBuilder(new RecordingApplePassSigner()))->build(['serialNumber' => 'card-1'], ['icon.png' => 'icon-bytes'], $this->workingDirectory);

        static::assertSame(['manifest.json', 'pass.pkpass'], array_values(array_diff(scandir($this->workingDirectory), ['.', '..'])));
    }

    /**
     * @return array<string, array{string}> File names that the builder must reject.
     */
    public static function invalidFileNameProvider(): array
    {
        return [
            'replaces pass.json' => ['pass.json'],
            'replaces manifest.json' => ['manifest.json'],
            'replaces signature' => ['signature'],
            'parent directory segment' => ['../icon.png'],
            'subdirectory' => ['sub/icon.png'],
            'hidden file' => ['.icon.png'],
            'starts with a digit' => ['1.png'],
        ];
    }

    /** Verifies that file names which could replace generated files or leave the archive root are rejected. */
    #[DataProvider('invalidFileNameProvider')]
    public function testRejectsInvalidFileNames(string $name): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid Apple Wallet pass file name.');

        (new ApplePassArchiveBuilder(new RecordingApplePassSigner()))->build([], [$name => 'bytes'], $this->workingDirectory);
    }
}
