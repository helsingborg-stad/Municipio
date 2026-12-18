<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use DateTimeZone;
use Municipio\Schema\EducationEvent;

/**
 * Whether an education event has ended.
 *
 * With occasions, it has ended when the last occasion has. Without occasions
 * (booked on request), it has ended after the day of its endDate, the last
 * day it runs. Without either it never ends.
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

        $now = $this->now ?? new DateTimeImmutable('now', $this->timezone);

        if ($occasions === []) {
            $endDate = ScheduleDates::toDateTime($educationEvent->getProperty('endDate'), $this->timezone);

            return $endDate !== null && $now >= $endDate->setTime(0, 0)->modify('+1 day');
        }

        $latest = max(array_map(static fn(array $occasion) => $occasion['end'] ?? $occasion['start'], $occasions));

        return $latest < $now;
    }
}
