<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use Municipio\TestUtils\WalletTestFiles;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests loading of Apple Wallet pass templates from a directory. */
class ApplePassTemplateLoaderTest extends TestCase
{
    private string $templateDirectory;

    /** Creates a template directory with a pass.json, an image and a file that is not an image. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->templateDirectory = WalletTestFiles::createTemporaryDirectory('apple-template-loader');
        file_put_contents($this->templateDirectory . '/pass.json', '{"serialNumber":"1"}');
        file_put_contents($this->templateDirectory . '/icon.png', 'icon-bytes');
        file_put_contents($this->templateDirectory . '/notes.txt', 'not an image');
    }

    /** Removes the temporary template directory. */
    protected function tearDown(): void
    {
        WalletTestFiles::removeDirectory($this->templateDirectory);
        parent::tearDown();
    }

    /** Verifies that pass.json is decoded into an array. */
    public function testLoadsPassDefinition(): void
    {
        static::assertSame(['serialNumber' => '1'], (new ApplePassTemplateLoader($this->templateDirectory))->loadPassDefinition());
    }

    /** Verifies that only PNG files are loaded, keyed by file name. */
    public function testLoadsOnlyPngFilesKeyedByFileName(): void
    {
        mkdir($this->templateDirectory . '/folder.png');

        static::assertSame(['icon.png' => 'icon-bytes'], (new ApplePassTemplateLoader($this->templateDirectory))->loadImages());
    }

    /** Verifies that a template directory whose path contains glob pattern characters still loads its images. */
    public function testLoadsImagesFromDirectoryWithGlobCharactersInPath(): void
    {
        $directory = $this->templateDirectory . '/templates[1]';
        mkdir($directory);
        file_put_contents($directory . '/icon.png', 'icon-bytes');

        static::assertSame(['icon.png' => 'icon-bytes'], (new ApplePassTemplateLoader($directory))->loadImages());
    }

    /** Verifies that a template without images is rejected. */
    public function testRejectsTemplateWithoutImages(): void
    {
        unlink($this->templateDirectory . '/icon.png');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The Apple Wallet pass template has no images.');

        (new ApplePassTemplateLoader($this->templateDirectory))->loadImages();
    }

    /** Verifies that a pass.json that is not valid JSON is rejected. */
    public function testRejectsInvalidPassDefinition(): void
    {
        file_put_contents($this->templateDirectory . '/pass.json', 'not json');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The Apple Wallet pass template is not valid JSON.');

        (new ApplePassTemplateLoader($this->templateDirectory))->loadPassDefinition();
    }
}
