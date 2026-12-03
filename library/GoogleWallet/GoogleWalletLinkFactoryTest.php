<?php

declare(strict_types=1);

namespace Municipio\GoogleWallet;

use PHPUnit\Framework\TestCase;

/** Tests Google Wallet save-link creation for generic objects. */
class GoogleWalletLinkFactoryTest extends TestCase
{
    private string $certificateDirectory;

    /** Creates a temporary certificate directory with a template and a temporary RSA private key file. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->certificateDirectory = sys_get_temp_dir() . '/google-wallet-certificates-' . bin2hex(random_bytes(8));
        mkdir($this->certificateDirectory . '/templates', 0o700, true);
        file_put_contents($this->certificateDirectory . '/templates/generic-object.json', json_encode([
            'header' => ['defaultValue' => ['language' => 'sv-SE', 'value' => '{{name}}']],
            'barcode' => ['type' => 'QR_CODE', 'value' => '{{code}}'],
        ], JSON_THROW_ON_ERROR));

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        static::assertNotFalse($key);
        static::assertTrue(openssl_pkey_export($key, $privateKey));
        file_put_contents($this->certificateDirectory . '/service-account.json', json_encode(['type' => 'service_account', 'client_email' => 'wallet@example.com', 'private_key' => $privateKey]));
    }

    /** Removes the temporary certificate directory. */
    protected function tearDown(): void
    {
        unlink($this->certificateDirectory . '/templates/generic-object.json');
        rmdir($this->certificateDirectory . '/templates');
        unlink($this->certificateDirectory . '/service-account.json');
        rmdir($this->certificateDirectory);
        parent::tearDown();
    }

    /** Verifies that the object identifiers and template fields are included in the signed save link. */
    public function testCreatesSaveLinkWithObjectIdentifiersAndTemplateFields(): void
    {
        $object = $this->getGenericObject($this->createLinkFactory(true)->createLink('object-1', [
            '{{name}}' => 'Ada',
            '{{code}}' => 'code',
        ]));

        static::assertSame('123456789.object-1', $object['id']);
        static::assertSame('123456789.example', $object['classId']);
        static::assertSame('ACTIVE', $object['state']);
        static::assertSame('Ada', $object['header']['defaultValue']['value']);
        static::assertSame('code', $object['barcode']['value']);
    }

    /** Verifies that a disabled card does not create a link. */
    public function testDoesNotCreateLinkWhenCardIsDisabled(): void
    {
        static::assertNull($this->createLinkFactory(false)->createLink('object-1', []));
    }

    /**
     * Decodes the signed generic object from a Google Wallet save link.
     *
     * @param string|null $link Google Wallet save link.
     * @return array<string, mixed> Decoded generic object.
     */
    private function getGenericObject(?string $link): array
    {
        static::assertIsString($link);
        $token = substr($link, strlen('https://pay.google.com/gp/v/save/'));
        $segments = explode('.', $token);
        $decodedPayload = base64_decode(strtr($segments[1], '-_', '+/'), true);
        static::assertIsString($decodedPayload);
        $claims = json_decode($decodedPayload, true, flags: JSON_THROW_ON_ERROR);

        return $claims['payload']['genericObjects'][0];
    }

    /**
     * @param bool $enabled Whether the card is enabled.
     * @return GoogleWalletLinkFactory A factory for the "example" class.
     */
    private function createLinkFactory(bool $enabled): GoogleWalletLinkFactory
    {
        $shared = new GoogleWalletConfig($this->certificateDirectory, '123456789', 'service-account.json');
        $card = new GoogleWalletCardConfig($shared, $enabled, 'templates', 'example');

        return new GoogleWalletLinkFactory($card, new GoogleWalletObjectFactory($card->getTemplateDirectory()));
    }
}
