<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeImmutable;
use DateTimeZone;
use Municipio\Schema\EducationEvent;

/**
 * Whether registration for an education event has closed.
 *
 * Registration closes after the last registration deadline or the end of the
 * booking period, whichever is later. Both are whole days, so registration is
 * open until the day after. Without either it never closes.
 */
class MapRegistrationIsClosed implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
        private ?DateTimeImmutable $now = null,
    ) {}

    public function map(EducationEvent $educationEvent): bool
    {
        $lastDays = array_column((new MapRegistrationDeadlines($this->timezone))->map($educationEvent), 'date');
        $lastDays[] = (new MapBookingPeriod($this->timezone))->map($educationEvent)['until'] ?? null;
        $lastDays = array_filter($lastDays, static fn(?string $date) => $date !== null);

        if ($lastDays === []) {
            return false;
        }

        $closesAt = new DateTimeImmutable(max($lastDays) . ' +1 day', $this->timezone);

        return ($this->now ?? new DateTimeImmutable('now', $this->timezone)) >= $closesAt;
    }
}
