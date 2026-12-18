<?php

declare(strict_types=1);

namespace Municipio\PostsList\ViewCallableProviders\Schema\EducationEvent;

use DateTimeImmutable;
use DateTimeInterface;
use Municipio\Helper\DateFormat;
use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostsList\ViewCallableProviders\ViewCallableProviderInterface;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Schedule;
use WpService\Contracts\_x;
use WpService\Contracts\WpDate;
use WpService\Contracts\WpTimezone;

/**
 * Class GetRunPeriod
 *
 * Provides the period an education event without occasions runs in, such as an offering on demand.
 * When the education event has occasions, they are shown instead, as on the education event view.
 */
class GetRunPeriod implements ViewCallableProviderInterface
{
    public function __construct(
        private WpDate&WpTimezone&_x $wpService,
    ) {}

    /**
     * Get a callable that retrieves the run period for an education event post
     *
     * @return callable
     */
    public function getCallable(): callable
    {
        return fn(PostObjectInterface $post): ?string => $this->getRunPeriod($post);
    }

    /**
     * Get the run period as "start - end", "From start" or "Until end".
     *
     * @param PostObjectInterface $post The education event post.
     * @return string|null The formatted run period, or null if there is none.
     */
    private function getRunPeriod(PostObjectInterface $post): ?string
    {
        $educationEvent = $post->getSchema();

        if (!$educationEvent instanceof EducationEvent) {
            return null;
        }

        if (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('eventSchedule'), Schedule::class) !== []) {
            return null;
        }

        $start = $this->toDateTime($educationEvent->getProperty('startDate'));
        $end = $this->toDateTime($educationEvent->getProperty('endDate'));

        return match (true) {
            $start !== null && $end !== null => $this->formatDate($start) . ' - ' . $this->formatDate($end),
            $start !== null => sprintf($this->wpService->_x('From %s', 'EducationEvent', 'municipio'), $this->formatDate($start)),
            $end !== null => sprintf($this->wpService->_x('Until %s', 'EducationEvent', 'municipio'), $this->formatDate($end)),
            default => null,
        };
    }

    /**
     * Converts a value to a DateTimeInterface if possible.
     *
     * @param mixed $value The value to convert (DateTimeInterface or string).
     * @return DateTimeInterface|null The date, or null if conversion fails.
     */
    private function toDateTime(mixed $value): ?DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            try {
                return new DateTimeImmutable($value, $this->wpService->wpTimezone());
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }

    /**
     * Formats a date in the site timezone.
     *
     * @param DateTimeInterface $date The date to format.
     * @return string The localized date.
     * @throws \UnexpectedValueException If the date cannot be formatted.
     */
    private function formatDate(DateTimeInterface $date): string
    {
        $formatted = $this->wpService->wpDate(DateFormat::getDateFormat('date'), $date->getTimestamp());
        if ($formatted === false) {
            throw new \UnexpectedValueException('Unable to format the education event date.');
        }

        return $formatted;
    }
}
