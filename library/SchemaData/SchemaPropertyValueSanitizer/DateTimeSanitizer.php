<?php

namespace Municipio\SchemaData\SchemaPropertyValueSanitizer;

use DateTime;
use DateTimeInterface;
use WpService\Contracts\WpTimezone;
use WpService\Implementations\NativeWpService;

/**
 * DateTimeSanitizer.
 *
 * Sanitizes DateTime values.
 */
class DateTimeSanitizer implements SchemaPropertyValueSanitizerInterface
{
    /**
     * Class constructor.
     *
     * @param mixed $inner The inner sanitizer.
     * @param WpTimezone $wpService The site timezone provider.
     */
    public function __construct(
        private $inner = new NullSanitizer(),
        private WpTimezone $wpService = new NativeWpService(),
    ) {}

    /**
     * @inheritDoc
     */
    public function sanitize(mixed $value, array $allowedTypes): mixed
    {
        if (in_array('\DateTimeInterface', $allowedTypes)) {
            return $this->sanitizeDate($value);
        }

        if (in_array('\DateTimeInterface[]', $allowedTypes)) {
            return array_map(fn ($date) => $this->sanitizeDate($date), $value);
        }

        return $this->inner->sanitize($value, $allowedTypes);
    }

    /**
     * Sanitize the date value.
     *
     * @param mixed $value The value to sanitize.
     * @return DateTimeInterface|string|null The sanitized date value.
     */
    private function sanitizeDate($value): DateTimeInterface|string|null
    {
        if (is_string($value)) {
            $timezone = $this->wpService->wpTimezone();
            $dateTime = date_create($value, $timezone);

            if ($dateTime) {
                return $dateTime->setTimezone($timezone);
            }
        }

        if ($value instanceof DateTimeInterface) {
            return DateTime::createFromInterface($value)->setTimezone($this->wpService->wpTimezone());
        }

        return $value;
    }
}
