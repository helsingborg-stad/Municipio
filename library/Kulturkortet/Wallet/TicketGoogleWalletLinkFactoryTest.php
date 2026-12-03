<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use Municipio\GoogleWallet\GoogleWalletCardConfig;
use Municipio\GoogleWallet\GoogleWalletConfig;
use Municipio\GoogleWallet\GoogleWalletLinkFactory;
use Municipio\GoogleWallet\GoogleWalletObjectFactory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests Google Wallet save-link creation for Kulturkortet tickets. */
class TicketGoogleWalletLinkFactoryTest extends TestCase
{
    private string $temporaryDirectory;

    /** Creates a temporary object template and a temporary RSA private key file. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryDirectory = sys_get_temp_dir() . '/kulturkortet-google-test-' . bin2hex(random_bytes(8));
        mkdir($this->temporaryDirectory . '/templates', 0o700, true);
        file_put_contents($this->temporaryDirectory . '/templates/generic-object.json', json_encode([
            'validTimeInterval' => ['end' => ['dateTime' => '{{giltigtTom_ISO8601}}']],
            'cardTitle' => ['defaultValue' => ['language' => 'sv-SE', 'value' => 'Kulturkortet']],
            'header' => ['defaultValue' => ['language' => 'sv-SE', 'value' => '{{fornamn}} {{efternamn}}']],
            'textModulesData' => [['id' => 'valid_until', 'header' => 'Giltigt till', 'body' => '{{giltigtTom_AAAA-MM-DD}}']],
            'barcode' => ['type' => 'QR_CODE', 'value' => '{{kortnummer}}'],
        ], JSON_THROW_ON_ERROR));

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        static::assertNotFalse($key);
        static::assertTrue(openssl_pkey_export($key, $privateKey));
        file_put_contents($this->temporaryDirectory . '/service-account.json', json_encode(['type' => 'service_account', 'client_email' => 'wallet@example.com', 'private_key' => $privateKey]));
    }

    /** Removes the temporary template and private key file. */
    protected function tearDown(): void
    {
        unlink($this->temporaryDirectory . '/templates/generic-object.json');
        rmdir($this->temporaryDirectory . '/templates');
        unlink($this->temporaryDirectory . '/service-account.json');
        rmdir($this->temporaryDirectory);
        parent::tearDown();
    }

    /** Verifies that ticket data is included in the signed save link. */
    public function testCreatesGoogleWalletSaveLinkWithTicketBarcode(): void
    {
        $link = $this->createGoogleWalletLinkFactory(true)->createLink([
            'id' => 'ticket-1',
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'barcode' => 'ticket-barcode',
            'validUntil' => '2030-12-31',
        ]);

        static::assertIsString($link);
        static::assertStringStartsWith('https://pay.google.com/gp/v/save/', $link);
        $token = substr($link, strlen('https://pay.google.com/gp/v/save/'));
        $segments = explode('.', $token);
        static::assertCount(3, $segments);
        $decodedPayload = base64_decode(strtr($segments[1], '-_', '+/'), true);
        static::assertIsString($decodedPayload);
        $claims = json_decode($decodedPayload, true, flags: JSON_THROW_ON_ERROR);

        static::assertSame('wallet@example.com', $claims['iss']);
        static::assertSame('google', $claims['aud']);
        static::assertSame('savetowallet', $claims['typ']);
        static::assertSame('ticket-barcode', $claims['payload']['genericObjects'][0]['barcode']['value']);
        static::assertSame('Ada Lovelace', $claims['payload']['genericObjects'][0]['header']['defaultValue']['value']);
        static::assertSame('123456789.kulturkortet', $claims['payload']['genericObjects'][0]['classId']);
    }

    /** Verifies that renewed tickets receive distinct objects with their original expiration time. */
    public function testUsesTicketAndExpirationDateForObjectIdentityAndPreservesExpirationDateTime(): void
    {
        $factory = $this->createGoogleWalletLinkFactory(true);

        $firstTicket = ['id' => 'customer-1', 'barcode' => 'ticket-old', 'validUntil' => '2030-12-31T23:59:58+02:00'];
        $renewedTicket = [...$firstTicket, 'barcode' => 'ticket-renewed'];
        $firstObject = $this->getGenericObject($factory->createLink($firstTicket));
        $renewedObject = $this->getGenericObject($factory->createLink($renewedTicket));

        static::assertNotSame($firstObject['id'], $renewedObject['id']);
        static::assertSame(
            '2030-12-31T23:59:58+02:00',
            $firstObject['validTimeInterval']['end']['dateTime'],
        );
        static::assertSame('2030-12-31', $firstObject['textModulesData'][0]['body']);
    }

    /** Verifies that a renewal with the same barcode gets a new object, so Google Wallet shows the new expiry date. */
    public function testRenewalWithSameBarcodeGetsNewObjectId(): void
    {
        $factory = $this->createGoogleWalletLinkFactory(true);

        $ticket = ['id' => 'customer-1', 'barcode' => 'ticket-1', 'validUntil' => '2030-12-31'];
        $renewedTicket = [...$ticket, 'validUntil' => '2031-12-31'];
        $object = $this->getGenericObject($factory->createLink($ticket));
        $renewedObject = $this->getGenericObject($factory->createLink($renewedTicket));

        static::assertNotSame($object['id'], $renewedObject['id']);
        static::assertSame('2031-12-31', $renewedObject['textModulesData'][0]['body']);
    }

    /** Verifies that a disabled Google Wallet card does not create a link. */
    public function testDoesNotCreateLinkWhenGoogleWalletIsDisabled(): void
    {
        static::assertNull($this->createGoogleWalletLinkFactory(false)->createLink([
            'barcode' => 'code',
            'validUntil' => '2030-12-31',
        ]));
    }

    /** Verifies that a ticket without a barcode cannot be added to Google Wallet. */
    public function testDoesNotCreateLinkWithoutBarcode(): void
    {
        static::assertNull($this->createGoogleWalletLinkFactory(true)->createLink(['validUntil' => '2030-12-31']));
    }

    /** Verifies that a ticket without an expiration date is rejected, as for Apple Wallet. */
    public function testRejectsTicketsWithoutExpirationDate(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The ticket does not contain a valid expiration date.');

        $this->createGoogleWalletLinkFactory(true)->createLink(['barcode' => 'ticket-barcode']);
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
     * Creates the Kulturkortet Google Wallet factory using the temporary template and key.
     *
     * @param bool $enabled Whether the Kulturkortet card is enabled.
     * @return TicketGoogleWalletLinkFactory A factory for the "kulturkortet" class.
     */
    private function createGoogleWalletLinkFactory(bool $enabled): TicketGoogleWalletLinkFactory
    {
        $shared = new GoogleWalletConfig($this->temporaryDirectory, '123456789', 'service-account.json');
        $card = new GoogleWalletCardConfig($shared, $enabled, 'templates', 'kulturkortet');

        return new TicketGoogleWalletLinkFactory(
            new GoogleWalletLinkFactory($card, new GoogleWalletObjectFactory($card->getTemplateDirectory())),
            new GoogleWalletPlaceholderFactory(),
        );
    }
}
