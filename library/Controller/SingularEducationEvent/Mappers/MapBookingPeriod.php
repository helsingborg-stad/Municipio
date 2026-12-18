<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Offer;

/**
 * Maps the period an education event can be booked in.
 *
 * An offer with availabilityStarts is a booking period, which is how an
 * offering on demand is passed on ("bookable from … until …"). Offers with
 * only availabilityEnds are registration deadlines, see
 * MapRegistrationDeadlines.
 */
class MapBookingPeriod implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
    ) {}

    /**
     * @return array{from: string, until: ?string}|null Dates as Y-m-d, from the first offer with a start.
     */
    public function map(EducationEvent $educationEvent): ?array
    {
        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('offers'), Offer::class) as $offer) {
            $from = ScheduleDates::toDateTime($offer->getProperty('availabilityStarts'), $this->timezone);
            if ($from !== null) {
                $until = ScheduleDates::toDateTime($offer->getProperty('availabilityEnds'), $this->timezone);
                return ['from' => $from->format('Y-m-d'), 'until' => $until?->format('Y-m-d')];
            }
        }

        return null;
    }
}
