<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Filter\SchemaObjectsFilter;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Rule;

/**
 * Evaluates filter rules against schema property values.
 */
class RuleMatcher
{
    /**
     * Evaluates a rule against a property value.
     *
     * @param mixed $value The property value.
     * @param Rule $rule The rule to evaluate.
     * @return bool Whether the rule matches.
     * @throws \InvalidArgumentException If a string is not valid UTF-8.
     */
    public function matches(mixed $value, Rule $rule): bool
    {
        return match ($rule->getOperator()) {
            Operator::EQUALS => $value === $rule->getValue(),
            Operator::NOT_EQUALS => $value !== $rule->getValue(),
            Operator::CONTAINS => $this->containsWords($value, $rule->getValue()),
            Operator::NOT_CONTAINS => !$this->containsWords($value, $rule->getValue()),
        };
    }

    /**
     * Matches all query words against one string or an element of an array.
     *
     * @param mixed $value The property value.
     * @param string $query The words to match.
     * @return bool Whether the words match.
     * @throws \InvalidArgumentException If a string is not valid UTF-8.
     */
    private function containsWords(mixed $value, string $query): bool
    {
        if (is_array($value)) {
            foreach ($value as $element) {
                if ($this->containsWords($element, $query)) {
                    return true;
                }
            }
            return false;
        }

        if (!is_string($value)) {
            return false;
        }

        $result = preg_match_all('/[\p{L}\p{N}\p{M}]+/u', $query, $matches);
        if ($result === false) {
            throw new \InvalidArgumentException('Filter query must be valid UTF-8.');
        }
        if ($result === 0) {
            return false;
        }

        foreach ($matches[0] as $word) {
            $pattern = '/(?<![\p{L}\p{N}\p{M}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}\p{M}])/iu';
            $matched = preg_match($pattern, $value);
            if ($matched === false) {
                throw new \InvalidArgumentException('Filter property must be valid UTF-8.');
            }
            if ($matched === 0) {
                return false;
            }
        }

        return true;
    }
}
