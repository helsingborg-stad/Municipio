<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use WpService\Contracts\_x;

/**
 * Formats a period of an education event, such as its run period or booking period.
 */
class PeriodFormatter
{
    public function __construct(
        private _x $wpService,
    ) {}

    /**
     * Format a period as "from – until", "From from" or "Until until".
     *
     * @param array{from: ?string, until: ?string}|null $period
     */
    public function format(?array $period): ?string
    {
        $from = $period['from'] ?? null;
        $until = $period['until'] ?? null;

        return match (true) {
            $from !== null && $until !== null => $from . ' – ' . $until,
            $from !== null => sprintf($this->wpService->_x('From %s', 'EducationEvent', 'municipio'), $from),
            $until !== null => sprintf($this->wpService->_x('Until %s', 'EducationEvent', 'municipio'), $until),
            default => null,
        };
    }
}
