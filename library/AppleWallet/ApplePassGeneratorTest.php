<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests generation of a signed Apple Wallet pass from a template directory and a signing certificate. */
class ApplePassGeneratorTest extends TestCase
{
    private const PASSWORD = 'secret';

    private string $certificateDirectory;

    /** Creates a certificate directory with a PKCS#12 identity, its WWDR certificate and a pass template. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = WalletTestFiles::createTemporaryDirectory('apple-generator');
        $identity = WalletTestFiles::createSigningIdentity(self::PASSWORD);
        file_put_contents($this->certificateDirectory . '/signing.p12', $identity['p12']);
        file_put_contents($this->certificateDirectory . '/wwdr.pem', $identity['certificate']);

        mkdir($this->certificateDirectory . '/templates');
        file_put_contents($this->certificateDirectory . '/templates/pass.json', json_encode([
            'passTypeIdentifier' => 'pass.example.test',
            'serialNumber' => '{{serial}}',
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->certificateDirectory . '/templates/icon.png', 'icon-bytes');
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that the generated archive contains the filled pass, its image, a manifest that hashes them, and a signature. */
    public function testGeneratesSignedPassArchive(): void
    {
        $files = WalletTestFiles::readZipEntries($this->createGenerator($this->createCard())->generate(['{{serial}}' => 'card-1']));

        static::assertSame(['icon.png', 'manifest.json', 'pass.json', 'signature'], array_keys($files));
        static::assertSame(['passTypeIdentifier' => 'pass.example.test', 'serialNumber' => 'card-1'], json_decode($files['pass.json'], true));
        static::assertSame(
            [
                'pass.json' => '1125287edd7b56f2efcb857ba946106fdbad8407',
                'icon.png' => '6d6e6f63f8d82bec73c3306e0e10a8fdbcb1ddbf',
            ],
            json_decode($files['manifest.json'], true),
        );
        static::assertSame("\x30", $files['signature'][0], 'The signature is DER-encoded.');
    }

    /** Verifies that the temporary working directory is removed after a successful generation. */
    public function testRemovesWorkingDirectoryAfterGeneration(): void
    {
        $builder = new RecordingApplePassArchiveBuilder(new ApplePassSigner($this->createCard()));

        $this->createGenerator($this->createCard(), $builder)->generate([]);

        static::assertNotNull($builder->workingDirectory);
        static::assertDirectoryDoesNotExist($builder->workingDirectory);
    }

    /** Verifies that the temporary working directory is removed even when the archive cannot be built. */
    public function testRemovesWorkingDirectoryWhenBuildFails(): void
    {
        $builder = new RecordingApplePassArchiveBuilder(new ApplePassSigner($this->createCard()), fail: true);

        try {
            $this->createGenerator($this->createCard(), $builder)->generate([]);
            static::fail('The failing archive builder must make generate() throw.');
        } catch (RuntimeException $exception) {
            static::assertSame('Build failed.', $exception->getMessage());
        }

        static::assertNotNull($builder->workingDirectory);
        static::assertDirectoryDoesNotExist($builder->workingDirectory);
    }

    /** Verifies that a card that is not configured cannot generate a pass. */
    public function testThrowsWhenCardIsNotConfigured(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Apple Wallet is not fully configured.');

        $this->createGenerator($this->createCard(enabled: false))->generate([]);
    }

    /**
     * @param bool $enabled Whether the card is enabled.
     * @return ApplePassCardConfig A card that uses the temporary certificate directory.
     */
    private function createCard(bool $enabled = true): ApplePassCardConfig
    {
        return new ApplePassCardConfig(
            new AppleWalletConfig($this->certificateDirectory, 'wwdr.pem'),
            $enabled,
            'templates',
            'signing.p12',
            self::PASSWORD,
        );
    }

    /**
     * @param ApplePassCardConfig $card Card settings.
     * @param ApplePassArchiveBuilder|null $archiveBuilder Archive builder to use instead of the default one.
     * @return ApplePassGenerator A generator for the card.
     */
    private function createGenerator(ApplePassCardConfig $card, ?ApplePassArchiveBuilder $archiveBuilder = null): ApplePassGenerator
    {
        return new ApplePassGenerator($card, new ApplePassTemplateLoader($card->getTemplateDirectory()), $archiveBuilder);
    }
}

/** Archive builder test double that records the working directory and can fail. */
class RecordingApplePassArchiveBuilder extends ApplePassArchiveBuilder
{
    public ?string $workingDirectory = null;

    /**
     * @param ApplePassSigner $signer Signer, unused by this test double.
     * @param bool $fail Whether build() throws.
     */
    public function __construct(ApplePassSigner $signer, private bool $fail = false)
    {
        parent::__construct($signer);
    }

    /** Records the working directory and returns an empty archive, or throws when configured to fail. */
    public function build(array $pass, array $images, string $workingDirectory): string
    {
        $this->workingDirectory = $workingDirectory;
        if ($this->fail) {
            throw new RuntimeException('Build failed.');
        }

        return '';
    }
}
