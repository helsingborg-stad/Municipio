<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Schema\EducationEvent;

/**
 * Maps the period an education event without occasions runs in.
 *
 * An offering on demand has no occasions, only the event's startDate and
 * endDate ("runs from … until …"). When there are occasions, they are shown
 * instead, so there is no run period.
 */
class MapRunPeriod implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
    ) {}

    /**
     * @return array{from: ?string, until: ?string}|null Dates as Y-m-d.
     */
    public function map(EducationEvent $educationEvent): ?array
    {
        if (ScheduleDates::getOccasions($educationEvent, $this->timezone) !== []) {
            return null;
        }

        $from = ScheduleDates::toDateTime($educationEvent->getProperty('startDate'), $this->timezone);
        $until = ScheduleDates::toDateTime($educationEvent->getProperty('endDate'), $this->timezone);

        if ($from === null && $until === null) {
            return null;
        }

        return ['from' => $from?->format('Y-m-d'), 'until' => $until?->format('Y-m-d')];
    }
}
