<?php

declare(strict_types=1);

namespace Municipio\AppleWallet;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests Apple Wallet pass data creation from the pass template. */
class ApplePassDataFactoryTest extends TestCase
{
    private string $templateDirectory;

    /** Creates a pass template with caller-provided placeholders. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->templateDirectory = sys_get_temp_dir() . '/apple-wallet-template-' . bin2hex(random_bytes(8));
        mkdir($this->templateDirectory, 0o700, true);
        file_put_contents($this->templateDirectory . '/pass.json', json_encode([
            'passTypeIdentifier' => 'pass.example.test',
            'serialNumber' => '{{serial}}',
            'storeCard' => ['secondaryFields' => [['key' => 'name', 'value' => 'Hello {{name}}']]],
        ], JSON_THROW_ON_ERROR));
    }

    /** Removes the temporary template. */
    protected function tearDown(): void
    {
        unlink($this->templateDirectory . '/pass.json');
        rmdir($this->templateDirectory);
        parent::tearDown();
    }

    /** Verifies that caller-provided placeholders are filled in every string value of the template. */
    public function testFillsCallerPlaceholders(): void
    {
        $passData = $this->createFactory()->create([
            '{{serial}}' => 'card-1',
            '{{name}}' => 'Ada',
        ]);

        static::assertSame('card-1', $passData['serialNumber']);
        static::assertSame('Hello Ada', $passData['storeCard']['secondaryFields'][0]['value']);
        static::assertSame('pass.example.test', $passData['passTypeIdentifier']);
        static::assertStringNotContainsString('{{', json_encode($passData, JSON_THROW_ON_ERROR));
    }

    /** Verifies that a template directory without pass.json is rejected. */
    public function testRejectsMissingPassDefinition(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to read an Apple Wallet pass template file.');

        $factory = new ApplePassDataFactory(new ApplePassTemplateLoader($this->templateDirectory . '/missing'));
        $factory->create([]);
    }

    /** @return ApplePassDataFactory A factory using the temporary template. */
    private function createFactory(): ApplePassDataFactory
    {
        return new ApplePassDataFactory(new ApplePassTemplateLoader($this->templateDirectory));
    }
}
