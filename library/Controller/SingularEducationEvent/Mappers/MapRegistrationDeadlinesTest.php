<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapRegistrationDeadlinesTest extends TestCase
{
    #[TestDox('reads deadlines from date-only schedules and offers, sorted and unique')]
    public function testReadsDeadlinesFromSchedulesAndOffers(): void
    {
        $educationEvent = Schema::educationEvent()
            ->eventSchedule([
                Schema::schedule()->startDate('2026-12-15')->description('Sista ansökningsdag'),
                Schema::schedule()->startDate('2026-06-15')->description('Sista ansökningsdag'),
                Schema::schedule()->startDate('2027-02-10 08:15:00')->endDate('2027-02-10 11:45:00'),
            ])
            ->offers([Schema::offer()->availabilityEnds('2026-12-15')]);

        static::assertSame(['2026-06-15', '2026-12-15'], (new MapRegistrationDeadlines())->map($educationEvent));
    }
}
