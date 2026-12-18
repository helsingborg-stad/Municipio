<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use DateTimeZone;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapRegistrationIsClosedTest extends TestCase
{
    #[TestDox('closes the day after the last registration deadline, in the site timezone')]
    public function testClosesAfterLastDeadline(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()->availabilityEnds('2026-12-14T23:00:00Z'),
            Schema::offer()->availabilityEnds('2026-12-26T23:00:00Z'),
        ]);
        $timezone = new DateTimeZone('Europe/Stockholm');

        static::assertFalse((new MapRegistrationIsClosed($timezone, new DateTimeImmutable('2026-12-27 23:59', $timezone)))->map($educationEvent));
        static::assertTrue((new MapRegistrationIsClosed($timezone, new DateTimeImmutable('2026-12-28 00:00', $timezone)))->map($educationEvent));
    }

    #[TestDox('closes the day after the booking period ends')]
    public function testClosesAfterBookingPeriod(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()->availabilityStarts('2026-12-18')->availabilityEnds('2026-12-27'),
        ]);

        static::assertFalse((new MapRegistrationIsClosed(null, new DateTimeImmutable('2026-12-27 12:00')))->map($educationEvent));
        static::assertTrue((new MapRegistrationIsClosed(null, new DateTimeImmutable('2026-12-28 08:00')))->map($educationEvent));
    }

    #[TestDox('never closes without a deadline or a booking period end')]
    public function testOpenWithoutLastDay(): void
    {
        $educationEvent = Schema::educationEvent()->offers([Schema::offer()->availabilityStarts('2020-01-01')]);

        static::assertFalse((new MapRegistrationIsClosed(null, new DateTimeImmutable('2026-12-28')))->map($educationEvent));
    }
}
