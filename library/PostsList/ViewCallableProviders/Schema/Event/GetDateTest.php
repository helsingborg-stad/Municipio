<?php

namespace Municipio\PostsList\ViewCallableProviders\Schema\Event;

use DateTimeImmutable;
use Municipio\PostsList\Config\FilterConfig\DefaultFilterConfig;
use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\Schema\BaseType;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\WpDate;

class GetDateTest extends TestCase
{
    #[TestDox('returns null when no schedules')]
    public function testReturnsNullWhenNoSchedules()
    {
        $post = new class extends \Municipio\PostObject\NullPostObject {
            public function getSchema(): BaseType
            {
                return Schema::event()->eventSchedule([]);
            }
        };

        $getDate = new GetDate(self::createWpService());
        $result = $getDate->getCallable()($post);

        $this->assertNull($result);
    }

    #[TestDox('returns single date when one passed schedule')]
    public function testReturnsSingleDateWhenOneUpcomingSchedule()
    {
        $date = new DateTimeImmutable('+1 day');
        $post = new class($date) extends \Municipio\PostObject\NullPostObject {
            public function __construct(
                private DateTimeImmutable $date,
            ) {}

            public function getSchema(): BaseType
            {
                $schedule = Schema::schedule()->startDate($this->date)->endDate($this->date);
                return Schema::event()->eventSchedule([$schedule]);
            }
        };
        $getDate = new GetDate(self::createWpService());
        $result = $getDate->getCallable()($post);

        $expected = $date->setTimezone(new \DateTimeZone('Europe/Stockholm'))->format('Y-m-d H:i - H:i');

        $this->assertEquals($expected, $result);
    }

    #[TestDox('returns the date of an education event')]
    public function testReturnsDateOfEducationEvent()
    {
        $date = new DateTimeImmutable('+1 day');
        $post = new class($date) extends \Municipio\PostObject\NullPostObject {
            public function __construct(
                private DateTimeImmutable $date,
            ) {}

            public function getSchema(): BaseType
            {
                $schedule = Schema::schedule()->startDate($this->date)->endDate($this->date);
                return Schema::educationEvent()->eventSchedule([$schedule]);
            }
        };
        $result = (new GetDate(self::createWpService()))->getCallable()($post);

        $expected = $date->setTimezone(new \DateTimeZone('Europe/Stockholm'))->format('Y-m-d H:i - H:i');

        $this->assertEquals($expected, $result);
    }

    #[TestDox('returns closest passed date when no upcoming schedules')]
    public function testReturnsClosestPassedDateWhenNoUpcomingSchedules()
    {
        $passedDate = new DateTimeImmutable('-1 day');
        $post = new class($passedDate) extends \Municipio\PostObject\NullPostObject {
            public function __construct(
                private DateTimeImmutable $passedDate,
            ) {}

            public function getSchema(): BaseType
            {
                $schedule1 = Schema::schedule()->startDate(new DateTimeImmutable('-2 days'))->endDate(new DateTimeImmutable('-2 days'));
                $schedule2 = Schema::schedule()->startDate($this->passedDate)->endDate($this->passedDate);
                return Schema::event()->eventSchedule([$schedule1, $schedule2]);
            }
        };
        $getDate = new GetDate(self::createWpService());
        $result = $getDate->getCallable()($post);

        $expected = $passedDate->setTimezone(new \DateTimeZone('Europe/Stockholm'))->format('Y-m-d H:i - H:i');

        $this->assertEquals($expected, $result);
    }

    #[TestDox('returns next upcoming date relative to supplied date')]
    public function testReturnsNextUpcomingDateRelativeToSuppliedDate()
    {
        $upcomingDate = new DateTimeImmutable('+10 days');
        $post = new class($upcomingDate) extends \Municipio\PostObject\NullPostObject {
            public function __construct(
                private DateTimeImmutable $upcomingDate,
            ) {}

            public function getSchema(): BaseType
            {
                $schedule1 = Schema::schedule()->startDate(new DateTimeImmutable('+5 days'))->endDate(new DateTimeImmutable('+5 days'));
                $schedule2 = Schema::schedule()->startDate($this->upcomingDate)->endDate($this->upcomingDate);
                return Schema::event()->eventSchedule([$schedule1, $schedule2]);
            }
        };

        $getDate = new GetDate(self::createWpService(), $upcomingDate->format('Y-m-d H:i'));
        $result = $getDate->getCallable()($post);
        $expected = $upcomingDate->setTimezone(new \DateTimeZone('Europe/Stockholm'))->format('Y-m-d H:i - H:i');

        static::assertSame($expected, $result);
    }

    /**
     * Verifies that event timestamps are formatted in the site timezone.
     */
    public function testDisplaysUtcEventTimesInSiteTimezone(): void
    {
        $post = new class extends \Municipio\PostObject\NullPostObject {
            public function getSchema(): BaseType
            {
                $schedule = Schema::schedule()
                    ->startDate(new DateTimeImmutable('2027-02-27T18:30:00Z'))
                    ->endDate(new DateTimeImmutable('2027-02-27T19:30:00Z'));
                return Schema::event()->eventSchedule([$schedule]);
            }
        };
        $getDate = new GetDate(self::createWpService(), '2027-01-01');

        $result = $getDate->getCallable()($post);

        $this->assertSame('2027-02-27 19:30 - 20:30', $result);
    }

    /**
     * Verifies formatting failures are not displayed as valid event dates.
     */
    public function testThrowsWhenDateFormattingFails(): void
    {
        $post = new class extends \Municipio\PostObject\NullPostObject {
            public function getSchema(): BaseType
            {
                return Schema::event()->eventSchedule([
                    Schema::schedule()->startDate(new DateTimeImmutable('2027-02-27T18:30:00Z')),
                ]);
            }
        };
        $wpService = new class implements WpDate {
            public function wpDate(string $format, ?int $timestamp = null, ?\DateTimeZone $timezone = null): string|false
            {
                return false;
            }
        };
        $getDate = new GetDate($wpService, '2027-01-01');

        $this->expectException(\UnexpectedValueException::class);
        $getDate->getCallable()($post);
    }

    /**
     * Creates a WordPress date formatter using the Stockholm site timezone.
     */
    private static function createWpService(): WpDate
    {
        return new class implements WpDate {
            public function wpDate(string $format, ?int $timestamp = null, ?\DateTimeZone $timezone = null): string|false
            {
                return (new DateTimeImmutable('@' . $timestamp))
                    ->setTimezone($timezone ?? new \DateTimeZone('Europe/Stockholm'))
                    ->format($format);
            }
        };
    }
}
