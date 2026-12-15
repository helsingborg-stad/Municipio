<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

/**
 * Reads text values from schema properties, which may hold anything.
 */
class Strings
{
    /**
     * The value if it is a non-empty string, else null.
     */
    public static function nonEmpty(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The non-empty strings among the values, in order.
     *
     * @return string[]
     */
    public static function nonEmptyList(array $values): array
    {
        return array_values(array_filter(array_map(self::nonEmpty(...), $values), static fn(?string $value) => $value !== null));
    }
}
