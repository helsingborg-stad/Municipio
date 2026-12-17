<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapBookingPeriodTest extends TestCase
{
    #[TestDox('reads the booking period from the first offer with availabilityStarts, in the site timezone')]
    public function testReadsBookingPeriod(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()->priceSpecification(Schema::priceSpecification()->price(120)),
            Schema::offer()->availabilityStarts('2026-12-17T23:00:00Z')->availabilityEnds('2026-12-26T23:00:00Z'),
        ]);

        static::assertSame(
            ['from' => '2026-12-18', 'until' => '2026-12-27'],
            (new MapBookingPeriod(new DateTimeZone('Europe/Stockholm')))->map($educationEvent),
        );
    }

    #[TestDox('has no end when the offer has no availabilityEnds')]
    public function testOpenEnded(): void
    {
        $educationEvent = Schema::educationEvent()->offers([Schema::offer()->availabilityStarts('2026-12-18')]);

        static::assertSame(['from' => '2026-12-18', 'until' => null], (new MapBookingPeriod())->map($educationEvent));
    }

    #[TestDox('returns null when no offer has availabilityStarts')]
    public function testNoBookingPeriod(): void
    {
        $educationEvent = Schema::educationEvent()->offers([Schema::offer()->availabilityEnds('2026-12-27')]);

        static::assertNull((new MapBookingPeriod())->map($educationEvent));
    }
}
