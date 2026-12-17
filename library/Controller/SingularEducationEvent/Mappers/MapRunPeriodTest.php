<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapRunPeriodTest extends TestCase
{
    #[TestDox('reads startDate and endDate in the site timezone when there are no occasions')]
    public function testReadsRunPeriod(): void
    {
        $educationEvent = Schema::educationEvent()->startDate('2026-12-31T23:00:00Z')->endDate('2027-06-14T22:00:00Z');

        static::assertSame(
            ['from' => '2027-01-01', 'until' => '2027-06-15'],
            (new MapRunPeriod(new DateTimeZone('Europe/Stockholm')))->map($educationEvent),
        );
    }

    #[TestDox('keeps a period with only an end')]
    public function testOnlyEnd(): void
    {
        $educationEvent = Schema::educationEvent()->endDate('2027-06-15');

        static::assertSame(['from' => null, 'until' => '2027-06-15'], (new MapRunPeriod())->map($educationEvent));
    }

    #[TestDox('returns null when there are occasions or no dates')]
    public function testNullWithOccasionsOrNoDates(): void
    {
        $withOccasions = Schema::educationEvent()
            ->startDate('2027-02-10 08:15')
            ->eventSchedule([Schema::schedule()->startDate('2027-02-10 08:15')->endDate('2027-02-10 11:45')]);

        static::assertNull((new MapRunPeriod())->map($withOccasions));
        static::assertNull((new MapRunPeriod())->map(Schema::educationEvent()));
    }
}
