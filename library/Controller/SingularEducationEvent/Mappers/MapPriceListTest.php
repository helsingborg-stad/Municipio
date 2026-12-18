<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\_x;

class MapPriceListTest extends TestCase
{
    #[TestDox('maps prices with optional name and unit, and the price info')]
    public function testMapsPrices(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()
                ->description('Personal går gratis.')
                ->priceSpecification(
                    Schema::priceSpecification()->name('Temalåda')->price('1200')->priceCurrency('SEK'),
                ),
            Schema::offer()->priceSpecification(
                Schema::unitPriceSpecification()->price(20)->priceCurrency('SEK')->unitText('per elev'),
            ),
        ]);

        static::assertSame(
            [
                'isFree' => false,
                'items' => [
                    ['name' => 'Temalåda', 'price' => '1 200 kr'],
                    ['name' => '', 'price' => '20 kr per elev'],
                ],
                'description' => 'Personal går gratis.',
            ],
            (new MapPriceList(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('is free of charge when isAccessibleForFree is set and there are no prices')]
    public function testFreeOfCharge(): void
    {
        $educationEvent = Schema::educationEvent()
            ->isAccessibleForFree(true)
            ->offers([
                Schema::offer()->url('https://example.com/anmalan'),
            ]);

        static::assertSame(
            ['isFree' => true, 'items' => [], 'description' => null],
            (new MapPriceList(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('does not take a registration deadline description as price info')]
    public function testIgnoresDeadlineDescription(): void
    {
        $educationEvent = Schema::educationEvent()
            ->isAccessibleForFree(true)
            ->offers([
                Schema::offer()->description('Sista anmälningsdag')->availabilityEnds('2026-12-26T23:00:00Z'),
            ]);

        static::assertSame(
            ['isFree' => true, 'items' => [], 'description' => null],
            (new MapPriceList(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('keeps price info without a price')]
    public function testPriceInfoWithoutPrice(): void
    {
        $educationEvent = Schema::educationEvent()->offers([Schema::offer()->description('Pris enligt offert.')]);

        static::assertSame(
            ['isFree' => false, 'items' => [], 'description' => 'Pris enligt offert.'],
            (new MapPriceList(static::wpService()))->map($educationEvent),
        );
    }

    #[TestDox('returns null when there is neither a price nor free of charge')]
    public function testNoPrice(): void
    {
        static::assertNull((new MapPriceList(static::wpService()))->map(Schema::educationEvent()));
    }

    private static function wpService(): _x
    {
        return new class implements _x {
            public function _x(string $text, string $context, string $domain = 'default'): string
            {
                return $text;
            }
        };
    }
}
