<?php

namespace Municipio\PostsList\ViewCallableProviders\Schema\Event;

use DateTimeInterface;
use Municipio\Helper\DateFormat;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostsList\ViewCallableProviders\ViewCallableProviderInterface;
use Municipio\Schema\BaseType;
use Municipio\Schema\Contracts\EventContract;
use Municipio\Schema\Schedule;
use WpService\Contracts\WpDate;

/**
 * Class GetDate
 *
 * Provides utility methods to retrieve event date information for event archives.
 */
class GetDate implements ViewCallableProviderInterface
{
    public function __construct(
        private WpDate $wpService,
        private ?string $dateFrom = 'now',
    ) {}

    /**
     * Get a callable that retrieves the date for an event post
     *
     * @return callable
     */
    public function getCallable(): callable
    {
        return fn(PostObjectInterface $post): ?string => $this->getDate($post->getSchema());
    }

    /**
     * Get the date of the first upcoming event occurrence.
     *
     * @param BaseType&EventContract $event The event object, of any event type.
     * @return string|null The formatted date string or null if no upcoming event.
     * @throws \UnexpectedValueException If a date cannot be formatted.
     */
    private function getDate(BaseType&EventContract $event): ?string
    {
        $schedules = EnsureArrayOf::ensureArrayOf($event->getProperty('eventSchedule'), Schedule::class);
        $schedule = self::getFirstUpcomingScheduleFromArrayOfSchedules(...$schedules) ?? self::getClosestPassedScheduleFromArrayOfSchedules(...$schedules);

        if ($schedule === null || !$schedule->getProperty('startDate') instanceof DateTimeInterface) {
            return null;
        }

        $date = $this->formatDate(
            DateFormat::getDateFormat('date-time'),
            $schedule->getProperty('startDate')->getTimestamp(),
        );

        // Append end time if available
        if ($schedule->getProperty('endDate') instanceof DateTimeInterface) {
            $endTime = $this->formatDate(
                DateFormat::getDateFormat('time'),
                $schedule->getProperty('endDate')->getTimestamp(),
            );
            $date .= ' - ' . $endTime;
        }

        return $date;
    }

    /**
     * Formats an event timestamp in the site timezone.
     *
     * @param string $format The date format.
     * @param int $timestamp The Unix timestamp.
     * @return string The localized date.
     * @throws \UnexpectedValueException If the timestamp cannot be formatted.
     */
    private function formatDate(string $format, int $timestamp): string
    {
        $formatted = $this->wpService->wpDate($format, $timestamp);
        if ($formatted === false) {
            throw new \UnexpectedValueException('Unable to format the event date.');
        }

        return $formatted;
    }

    /**
     * Finds the first upcoming Schedule from an array of schedules.
     *
     * @param Schedule ...$schedules One or more Schedule objects.
     * @return Schedule|null The first upcoming Schedule or null if none found.
     */
    private function getFirstUpcomingScheduleFromArrayOfSchedules(Schedule ...$schedules): ?Schedule
    {
        usort(
            $schedules,
            static fn(Schedule $a, Schedule $b) => $a->getProperty('startDate') <=> $b->getProperty('startDate'),
        );
        $now = new \DateTime($this->dateFrom ?? 'now');
        foreach ($schedules as $schedule) {
            if ($schedule->getProperty('startDate') < $now) {
                continue;
            }

            return $schedule;
        }

        return null;
    }

    /**
     * Finds the closest passed Schedule from an array of schedules.
     *
     * @param Schedule ...$schedules One or more Schedule objects.
     * @return Schedule|null The closest passed Schedule or null if none found.
     */
    private function getClosestPassedScheduleFromArrayOfSchedules(Schedule ...$schedules): ?Schedule
    {
        usort(
            $schedules,
            static fn(Schedule $a, Schedule $b) => $b->getProperty('startDate') <=> $a->getProperty('startDate'),
        );
        $now = $this->dateFrom ? new \DateTime($this->dateFrom) : new \DateTime();
        foreach ($schedules as $schedule) {
            if ($schedule->getProperty('startDate') > $now) {
                continue;
            }

            return $schedule;
        }

        return null;
    }
}
