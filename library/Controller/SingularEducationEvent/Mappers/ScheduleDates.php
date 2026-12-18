<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Schedule;

/**
 * Reads the dates of an education event's schedules.
 *
 * Imported schema keeps dates as strings, while schema built in code uses
 * DateTime objects, so both are accepted. A schedule with a start time or an
 * end date is an occasion. A schedule with only a date (midnight, no end) is
 * a registration deadline, which is how the internal offering transform
 * passes deadlines on. Dates without a timezone are read in the given (site)
 * timezone, as the schema date sanitizer does, and dates with one (such as
 * UTC from the index) are converted to it.
 */
class ScheduleDates
{
    /**
     * Get the schedules that are occasions, sorted by start date.
     *
     * @return array<array{start: DateTimeImmutable, end: ?DateTimeImmutable, description: string}>
     */
    public static function getOccasions(EducationEvent $educationEvent, ?DateTimeZone $timezone = null): array
    {
        return array_values(array_filter(
            self::getSchedules($educationEvent, $timezone),
            static fn(array $schedule) => !self::isDateOnly($schedule),
        ));
    }

    /**
     * Get the schedules that are registration deadlines, sorted by date.
     *
     * @return array<array{date: DateTimeImmutable, description: string}>
     */
    public static function getDeadlines(EducationEvent $educationEvent, ?DateTimeZone $timezone = null): array
    {
        return array_values(array_map(
            static fn(array $schedule) => ['date' => $schedule['start'], 'description' => $schedule['description']],
            array_filter(self::getSchedules($educationEvent, $timezone), self::isDateOnly(...)),
        ));
    }

    /**
     * Convert a date value from a schema property to a DateTimeImmutable.
     */
    public static function toDateTime(mixed $value, ?DateTimeZone $timezone = null): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value);

            return $timezone === null ? $date : $date->setTimezone($timezone);
        }

        return is_string($value) ? self::parseDateString(trim($value), $timezone) : null;
    }

    /**
     * Parse a date string in the formats the schema may hold, in the given timezone.
     */
    private static function parseDateString(string $value, ?DateTimeZone $timezone): ?DateTimeImmutable
    {
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s', 'Y-m-d'] as $format) {
            $date = $value === '' ? false : DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);

            if ($date !== false) {
                return $timezone === null ? $date : $date->setTimezone($timezone);
            }
        }

        return null;
    }

    /**
     * @return array<array{start: DateTimeImmutable, end: ?DateTimeImmutable, description: string}>
     */
    private static function getSchedules(EducationEvent $educationEvent, ?DateTimeZone $timezone): array
    {
        $schedules = [];

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('eventSchedule'), Schedule::class) as $schedule) {
            $start = self::toDateTime($schedule->getProperty('startDate'), $timezone);

            if ($start === null) {
                continue;
            }

            $description = $schedule->getProperty('description');

            $schedules[] = [
                'start' => $start,
                'end' => self::toDateTime($schedule->getProperty('endDate'), $timezone),
                'description' => is_string($description) ? $description : '',
            ];
        }

        usort($schedules, static fn(array $a, array $b) => $a['start'] <=> $b['start']);

        return $schedules;
    }

    private static function isDateOnly(array $schedule): bool
    {
        return $schedule['end'] === null && $schedule['start']->format('H:i:s') === '00:00:00';
    }
}
