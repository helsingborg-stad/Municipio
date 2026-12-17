<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\Wallet;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests mapping of Vitec tickets to Google Wallet placeholders. */
class GoogleWalletPlaceholderFactoryTest extends TestCase
{
    /** Verifies that Google Wallet receives the exact expiration time and the expiration date. */
    public function testIncludesOriginalExpirationDateTimeAndDate(): void
    {
        $placeholders = (new GoogleWalletPlaceholderFactory())->create(
            ['validUntil' => '2030-12-31T23:59:58+02:00'],
            'ticket-barcode',
        );

        static::assertSame('2030-12-31T23:59:58+02:00', $placeholders['{{giltigtTom_ISO8601}}']);
        static::assertSame('2030-12-31', $placeholders['{{giltigtTom_AAAA-MM-DD}}']);
    }

    /** Verifies that card placeholders are filled from the ticket and the barcode is the card number. */
    public function testFillsCardPlaceholdersFromTicket(): void
    {
        $placeholders = (new GoogleWalletPlaceholderFactory())->create(
            ['firstname' => ' Ada ', 'lastname' => 'Lovelace', 'validUntil' => '2030-12-31T23:59:58+02:00'],
            'ticket-barcode',
        );

        static::assertSame([
            '{{kortnummer}}' => 'ticket-barcode',
            '{{fornamn}}' => 'Ada',
            '{{efternamn}}' => 'Lovelace',
            '{{giltigtTom_ISO8601}}' => '2030-12-31T23:59:58+02:00',
            '{{giltigtTom_AAAA-MM-DD}}' => '2030-12-31',
        ], $placeholders);
    }

    /** Verifies that a ticket without an expiration date is rejected. */
    public function testRejectsTicketsWithoutExpirationDate(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The ticket does not contain a valid expiration date.');

        (new GoogleWalletPlaceholderFactory())->create(['firstname' => 'Ada'], 'ticket-barcode');
    }
}
