<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapRegistrationDeadlinesTest extends TestCase
{
    #[TestDox('reads deadlines with their description from date-only schedules and offers, sorted and unique')]
    public function testReadsDeadlinesFromSchedulesAndOffers(): void
    {
        $educationEvent = Schema::educationEvent()
            ->eventSchedule([
                Schema::schedule()->startDate('2026-12-15'),
                Schema::schedule()->startDate('2026-06-15')->description('Inför hösten'),
                Schema::schedule()->startDate('2027-02-10 08:15:00')->endDate('2027-02-10 11:45:00'),
            ])
            ->offers([Schema::offer()->availabilityEnds('2026-12-15')]);

        static::assertSame(
            [
                ['date' => '2026-06-15', 'description' => 'Inför hösten'],
                ['date' => '2026-12-15', 'description' => ''],
            ],
            (new MapRegistrationDeadlines())->map($educationEvent),
        );
    }

    #[TestDox('reads UTC dates from the index as deadlines in the site timezone')]
    public function testReadsUtcDatesInSiteTimezone(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2026-06-14T22:00:00Z'),
            Schema::schedule()->startDate('2026-12-14T23:00:00Z'),
        ]);

        $mapper = new MapRegistrationDeadlines(new DateTimeZone('Europe/Stockholm'));

        static::assertSame(['2026-06-15', '2026-12-15'], array_column($mapper->map($educationEvent), 'date'));
    }

    #[TestDox('uses the offer name as the deadline description')]
    public function testUsesOfferNameAsDescription(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()->name('Applies to both sessions')->availabilityEnds('2026-12-26T23:00:00Z'),
        ]);

        $mapper = new MapRegistrationDeadlines(new DateTimeZone('Europe/Stockholm'));

        static::assertSame(
            [['date' => '2026-12-27', 'description' => 'Applies to both sessions']],
            $mapper->map($educationEvent),
        );
    }

    #[TestDox('leaves out offers with availabilityStarts, which are booking periods')]
    public function testLeavesOutBookingPeriods(): void
    {
        $educationEvent = Schema::educationEvent()->offers([
            Schema::offer()->availabilityStarts('2026-12-18')->availabilityEnds('2026-12-27'),
        ]);

        static::assertSame([], (new MapRegistrationDeadlines())->map($educationEvent));
    }

    #[TestDox('reads the endTime of the register action as a deadline in the site timezone')]
    public function testReadsRegisterActionEndTime(): void
    {
        $educationEvent = Schema::educationEvent()->potentialAction([
            Schema::action()->setProperty('type', 'RegisterAction')->setProperty('endTime', '2026-12-26T23:00:00Z'),
            Schema::action()->setProperty('type', 'JoinAction')->setProperty('endTime', '2026-12-30T23:00:00Z'),
        ]);

        $mapper = new MapRegistrationDeadlines(new DateTimeZone('Europe/Stockholm'));

        static::assertSame([['date' => '2026-12-27', 'description' => '']], $mapper->map($educationEvent));
    }
}
