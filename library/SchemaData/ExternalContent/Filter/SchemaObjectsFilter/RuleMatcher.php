<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Filter\SchemaObjectsFilter;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Rule;
use Municipio\SchemaData\ExternalContent\Filter\WordTokenizer\WordTokenizer;

/**
 * Evaluates filter rules against schema property values.
 */
class RuleMatcher
{
    /**
     * Constructor.
     *
     * @param WordTokenizer $wordTokenizer Splits queries into words.
     */
    public function __construct(
        private WordTokenizer $wordTokenizer = new WordTokenizer(),
    ) {}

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
     * Matches all query words against one string or an element of a list.
     * Associative arrays (nested objects) never match, so that words in
     * nested properties such as @type or @id are not matched.
     *
     * @param mixed $value The property value.
     * @param string $query The words to match.
     * @return bool Whether the words match.
     * @throws \InvalidArgumentException If a string is not valid UTF-8.
     */
    private function containsWords(mixed $value, string $query): bool
    {
        if (is_array($value) && array_is_list($value)) {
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

        $words = $this->wordTokenizer->tokenize($query);
        if ($words === []) {
            return false;
        }

        $wordCharacters = WordTokenizer::WORD_CHARACTERS;
        foreach ($words as $word) {
            $pattern = '/(?<![' . $wordCharacters . '])' . preg_quote($word, '/') . '(?![' . $wordCharacters . '])/iu';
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
