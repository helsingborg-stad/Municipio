<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Acf;

/**
 * The value of the external content filter rules field.
 *
 * A list of rule groups, each a list of rules with a property path, an operator and a
 * value. An object must match at least one rule in every group.
 */
final class FilterRulesValue
{
    public const OPERATORS = ['EQUALS', 'NOT_EQUALS', 'CONTAINS', 'NOT_CONTAINS'];

    /**
     * Normalizes a stored or submitted value.
     *
     * Drops rules without a property path and groups without rules, and falls back to
     * EQUALS for unknown operators.
     *
     * @param mixed $value
     * @return array<int, array<int, array{property_path: string, operator: string, value: string}>>
     */
    public static function normalize(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $groups = [];
        foreach ($value as $group) {
            if (!is_array($group)) {
                continue;
            }

            $rules = [];
            foreach ($group as $rule) {
                if (!is_array($rule) || !is_scalar($rule['property_path'] ?? null)) {
                    continue;
                }

                $propertyPath = trim((string) $rule['property_path']);
                if ($propertyPath === '') {
                    continue;
                }

                $operator = $rule['operator'] ?? null;
                $value    = $rule['value'] ?? '';
                $rules[]  = [
                    'property_path' => $propertyPath,
                    'operator'      => in_array($operator, self::OPERATORS, true) ? $operator : 'EQUALS',
                    'value'         => is_scalar($value) ? (string) $value : '',
                ];
            }

            if ($rules !== []) {
                $groups[] = $rules;
            }
        }

        return $groups;
    }

    /**
     * Whether a submitted value has a rule without a property path.
     *
     * @param mixed $value
     * @return bool
     */
    public static function hasRuleWithoutPropertyPath(mixed $value): bool
    {
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $group) {
            foreach (is_array($group) ? $group : [] as $rule) {
                if (is_array($rule) && trim((string) (is_scalar($rule['property_path'] ?? null) ? $rule['property_path'] : '')) === '') {
                    return true;
                }
            }
        }

        return false;
    }
}
