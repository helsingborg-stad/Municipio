<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests Google Wallet generic object template loading and placeholder replacement. */
class GoogleWalletObjectFactoryTest extends TestCase
{
    private string $templateDirectory;

    /** Creates a template with placeholders. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->templateDirectory = sys_get_temp_dir() . '/google-wallet-template-' . bin2hex(random_bytes(8));
        mkdir($this->templateDirectory, 0o700, true);
        file_put_contents($this->templateDirectory . '/generic-object.json', json_encode([
            'cardTitle' => ['defaultValue' => ['language' => 'sv-SE', 'value' => 'Example']],
            'header' => ['defaultValue' => ['language' => 'sv-SE', 'value' => '{{name}}']],
            'barcode' => ['type' => 'QR_CODE', 'value' => '{{code}}'],
        ], JSON_THROW_ON_ERROR));
    }

    /** Removes the temporary template. */
    protected function tearDown(): void
    {
        unlink($this->templateDirectory . '/generic-object.json');
        rmdir($this->templateDirectory);
        parent::tearDown();
    }

    /** Verifies that placeholders are filled in every string value and literal values are kept. */
    public function testFillsPlaceholdersInStringValues(): void
    {
        $object = $this->createFactory()->create(['{{name}}' => 'Ada', '{{code}}' => 'ticket-barcode']);

        static::assertSame('Ada', $object['header']['defaultValue']['value']);
        static::assertSame('ticket-barcode', $object['barcode']['value']);
        static::assertSame('Example', $object['cardTitle']['defaultValue']['value']);
    }

    /** Verifies that values containing JSON-special characters are inserted without breaking the object. */
    public function testInsertsValuesWithQuotesAndBackslashesSafely(): void
    {
        $object = $this->createFactory()->create(['{{name}}' => 'Ada "Lovelace" \\ 1', '{{code}}' => 'code']);

        static::assertSame('Ada "Lovelace" \\ 1', $object['header']['defaultValue']['value']);
    }

    /** Verifies that a missing template is rejected. */
    public function testRejectsMissingTemplate(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The Google Wallet object template is missing or not valid JSON.');

        $factory = new GoogleWalletObjectFactory($this->templateDirectory . '/missing');
        $factory->create([]);
    }

    /** @return GoogleWalletObjectFactory A factory using the temporary template directory. */
    private function createFactory(): GoogleWalletObjectFactory
    {
        return new GoogleWalletObjectFactory($this->templateDirectory);
    }
}
