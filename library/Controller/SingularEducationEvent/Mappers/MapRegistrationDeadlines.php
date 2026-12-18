<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Offer;

/**
 * Maps the registration deadlines of an education event.
 *
 * Deadlines are read from date-only schedules, from the offers'
 * availabilityEnds and from the endTime of the register action, so the view
 * works with each way of passing them on.
 * A schedule's description or an offer's name, e.g. "Applies to both
 * sessions", is kept. An offer that also has availabilityStarts is a booking
 * period, not a deadline, see MapBookingPeriod.
 */
class MapRegistrationDeadlines implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
    ) {}

    /**
     * @return array<array{date: string, description: string}> Dates as Y-m-d, sorted and
     *     unique, each with the first description given for it.
     */
    public function map(EducationEvent $educationEvent): array
    {
        $deadlines = ScheduleDates::getDeadlines($educationEvent, $this->timezone);

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('offers'), Offer::class) as $offer) {
            $date = ScheduleDates::toDateTime($offer->getProperty('availabilityEnds'), $this->timezone);
            if ($date !== null && $offer->getProperty('availabilityStarts') === null) {
                $name = $offer->getProperty('name');
                $deadlines[] = ['date' => $date, 'description' => is_string($name) ? $name : ''];
            }
        }

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('potentialAction'), BaseType::class) as $action) {
            $isRegisterAction = $action->getType() === 'RegisterAction' || $action->getProperty('type') === 'RegisterAction';
            $date = $isRegisterAction ? ScheduleDates::toDateTime($action->getProperty('endTime'), $this->timezone) : null;
            if ($date !== null) {
                $deadlines[] = ['date' => $date, 'description' => ''];
            }
        }

        $byDate = [];

        foreach ($deadlines as $deadline) {
            $date = $deadline['date']->format('Y-m-d');
            $description = trim($deadline['description']);

            if (($byDate[$date] ?? '') === '') {
                $byDate[$date] = $description;
            }
        }

        ksort($byDate);

        return array_map(
            static fn(string $date, string $description) => ['date' => $date, 'description' => $description],
            array_keys($byDate),
            array_values($byDate),
        );
    }
}
