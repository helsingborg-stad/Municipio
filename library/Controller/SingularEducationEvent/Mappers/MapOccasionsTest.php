<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class MapOccasionsTest extends TestCase
{
    #[TestDox('maps occasions with time and description, sorted by start')]
    public function testMapsOccasionsSorted(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2027-02-10 12:30:00')->endDate('2027-02-10 16:00:00')->description('Eftermiddag'),
            Schema::schedule()->startDate('2027-02-10 08:15:00')->endDate('2027-02-10 11:45:00')->description('Förmiddag'),
        ]);

        static::assertSame(
            [
                ['startDate' => '2027-02-10 08:15', 'time' => '2027-02-10 08:15 - 11:45', 'description' => 'Förmiddag'],
                ['startDate' => '2027-02-10 12:30', 'time' => '2027-02-10 12:30 - 16:00', 'description' => 'Eftermiddag'],
            ],
            (new MapOccasions())->map($educationEvent),
        );
    }

    #[TestDox('leaves out date-only schedules, which are registration deadlines')]
    public function testLeavesOutDeadlines(): void
    {
        $educationEvent = Schema::educationEvent()->eventSchedule([
            Schema::schedule()->startDate('2026-12-10')->description('Sista ansökningsdag'),
            Schema::schedule()->startDate(new DateTimeImmutable('2026-12-01 09:45'))->description(''),
        ]);

        $occasions = (new MapOccasions())->map($educationEvent);

        static::assertCount(1, $occasions);
        static::assertSame('2026-12-01 09:45', $occasions[0]['time']);
    }

    #[TestDox('returns no occasions for an offering without schedule')]
    public function testNoSchedule(): void
    {
        static::assertSame([], (new MapOccasions())->map(Schema::educationEvent()));
    }
}
