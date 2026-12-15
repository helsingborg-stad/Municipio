<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use DateTimeZone;
use Municipio\Schema\EducationEvent;

/**
 * Maps the occasions of an education event to rows for the "Date & time" card.
 */
class MapOccasions implements EducationEventDataMapperInterface
{
    public function __construct(
        private ?DateTimeZone $timezone = null,
    ) {}

    /**
     * @return array<array{startDate: string, time: string, description: string}>
     */
    public function map(EducationEvent $educationEvent): array
    {
        return array_map(
            static fn(array $occasion) => [
                'startDate' => $occasion['start']->format('Y-m-d H:i'),
                'time' => $occasion['start']->format('Y-m-d H:i') . ($occasion['end'] ? ' - ' . $occasion['end']->format('H:i') : ''),
                'description' => $occasion['description'],
            ],
            ScheduleDates::getOccasions($educationEvent, $this->timezone),
        );
    }
}
