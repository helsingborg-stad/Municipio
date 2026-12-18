<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapIsInThePastTest extends TestCase
{
    #[TestDox('is in the past when the last occasion has ended')]
    public function testPastWhenLastOccasionEnded(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2026-12-01 09:45:00'),
            Schema::schedule()->startDate('2026-12-02 09:45:00'),
        ]);

        static::assertTrue((new MapIsInThePast(null, new DateTimeImmutable('2026-12-03')))->map($educationEvent));
        static::assertFalse((new MapIsInThePast(null, new DateTimeImmutable('2026-12-02 08:00')))->map($educationEvent));
    }

    #[TestDox('reads dates without a timezone in the site timezone')]
    public function testReadsDatesInSiteTimezone(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2027-02-10 08:15:00')->endDate('2027-02-10 11:45:00'),
        ]);
        $mapper = new MapIsInThePast(new \DateTimeZone('Europe/Stockholm'), new DateTimeImmutable('2027-02-10 11:00:00', new \DateTimeZone('UTC')));

        // 11:00 UTC is 12:00 in Stockholm, after the occasion ended at 11:45 local time.
        static::assertTrue($mapper->map($educationEvent));
    }

    #[TestDox('is not in the past without occasions or endDate, even with passed deadlines')]
    public function testNeverPastWithoutOccasions(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2020-01-01'),
        ]);

        static::assertFalse((new MapIsInThePast(null, new DateTimeImmutable('2026-12-03')))->map($educationEvent));
    }

    #[TestDox('without occasions, is in the past after the day of endDate in the site timezone')]
    public function testPastAfterEndDateWithoutOccasions(): void
    {
        $timezone = new \DateTimeZone('Europe/Stockholm');
        $educationEvent = Schema::educationEvent()->endDate('2027-06-14T22:00:00Z');

        static::assertFalse((new MapIsInThePast($timezone, new DateTimeImmutable('2027-06-15 23:00', $timezone)))->map($educationEvent));
        static::assertTrue((new MapIsInThePast($timezone, new DateTimeImmutable('2027-06-16 00:00', $timezone)))->map($educationEvent));
    }
}
