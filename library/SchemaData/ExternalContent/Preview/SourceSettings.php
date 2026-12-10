<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

/**
 * Unsaved settings for one source, keyed by the ACF sub field names.
 */
class SourceSettings
{
    /**
     * Constructor.
     *
     * @param array $values Raw values, e.g. from a request.
     */
    public function __construct(
        private array $values,
    ) {}

    /**
     * Get a trimmed string value, or an empty string.
     */
    public function get(string $key): string
    {
        return self::stringFrom($this->values, $key);
    }

    /**
     * Get the filter rules.
     *
     * @return array<array{property_path: string, operator: string, value: string}>
     */
    public function getRules(): array
    {
        $rules = is_array($this->values['rules'] ?? null) ? $this->values['rules'] : [];

        return array_values(array_map(static fn($rule) => [
            'property_path' => self::stringFrom((array) $rule, 'property_path'),
            'operator'      => self::stringFrom((array) $rule, 'operator'),
            'value'         => self::stringFrom((array) $rule, 'value'),
        ], $rules));
    }

    /**
     * Get the rules relation, AND or OR.
     */
    public function getRelation(): string
    {
        return $this->get('rules_relation') === 'AND' ? 'AND' : 'OR';
    }

    /**
     * Get a trimmed string value from an array.
     */
    private static function stringFrom(array $values, string $key): string
    {
        return is_scalar($values[$key] ?? null) ? trim((string) $values[$key]) : '';
    }
}
