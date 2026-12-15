<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use DateTimeZone;
use Municipio\Schema\EducationEvent;

/**
 * Whether all occasions of an education event have ended.
 *
 * An offering without occasions (booked on request) is never in the past.
 */
class MapIsInThePast implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
        private ?DateTimeImmutable $now = null,
    ) {}

    public function map(EducationEvent $educationEvent): bool
    {
        $occasions = ScheduleDates::getOccasions($educationEvent, $this->timezone);

        if ($occasions === []) {
            return false;
        }

        $latest = max(array_map(static fn(array $occasion) => $occasion['end'] ?? $occasion['start'], $occasions));

        return $latest < ($this->now ?? new DateTimeImmutable('now', $this->timezone));
    }
}
