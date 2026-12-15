<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Offer;

/**
 * Maps the registration deadlines of an education event.
 *
 * Deadlines are read from date-only schedules and from the offers'
 * availabilityEnds, so the view works with both ways of passing them on.
 */
class MapRegistrationDeadlines implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
    ) {}

    /**
     * @return string[] Dates as Y-m-d, sorted and unique.
     */
    public function map(EducationEvent $educationEvent): array
    {
        $dates = ScheduleDates::getDeadlines($educationEvent, $this->timezone);

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('offers'), Offer::class) as $offer) {
            $date = ScheduleDates::toDateTime($offer->getProperty('availabilityEnds'), $this->timezone);
            if ($date !== null) {
                $dates[] = $date;
            }
        }

        $formatted = array_unique(array_map(static fn($date) => $date->format('Y-m-d'), $dates));
        sort($formatted);

        return array_values($formatted);
    }
}
