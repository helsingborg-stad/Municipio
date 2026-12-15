<?php

namespace Municipio\SchemaData\ExternalContent\Filter\Transforms;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Rule;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\RuleSet;
use Municipio\SchemaData\ExternalContent\Filter\Transforms\Contracts\FilterDefinitionToString;
use Municipio\SchemaData\ExternalContent\Filter\WordTokenizer\WordTokenizer;

/**
 * Transforms a FilterDefinition into a URL-encoded Typesense filter_by parameter.
 *
 * Expressions are built as strings, or as true/false for rules that match every
 * or no document (word operators whose value contains no words). Those constants
 * are folded away so that the resulting filter only contains real clauses.
 */
class FilterDefinitionToTypesenseParams implements FilterDefinitionToString
{
    /**
     * Constructor.
     *
     * @param WordTokenizer $wordTokenizer Splits word operator values into words.
     */
    public function __construct(
        private WordTokenizer $wordTokenizer = new WordTokenizer(),
    ) {}

    /**
     * Transforms a FilterDefinition into a URL-encoded Typesense filter_by parameter.
     *
     * @param FilterDefinition $filterDefinition
     * @return string The filter_by parameter, or an empty string if every document matches.
     * @throws \InvalidArgumentException If the filter can never match any document.
     */
    public function transform(FilterDefinition $filterDefinition): string
    {
        $ruleSets = array_filter(
            $filterDefinition->getRuleSets(),
            static fn(RuleSet $ruleSet) => !empty($ruleSet->getRules())
        );

        if (empty($ruleSets)) {
            return 'filter_by=';
        }

        $expressions = array_map(fn(RuleSet $ruleSet) => $this->formatRuleSet($ruleSet), $ruleSets);
        $expression  = $this->combine($expressions, $filterDefinition->getRelation());

        if ($expression === true) {
            return '';
        }

        if ($expression === false) {
            throw new \InvalidArgumentException('External content filter can never match any document.');
        }

        return 'filter_by=' . rawurlencode($expression);
    }

    /**
     * Formats a single RuleSet into a Typesense expression.
     *
     * @param RuleSet $ruleSet
     * @return string|bool
     */
    private function formatRuleSet(RuleSet $ruleSet): string|bool
    {
        $expressions = array_map(fn(Rule $rule) => $this->formatRule($rule), $ruleSet->getRules());

        return $this->combine($expressions, $ruleSet->getRelation() === Relation::AND ? Relation::AND : Relation::OR);
    }

    /**
     * Formats a single Rule into a Typesense expression.
     *
     * @param Rule $rule
     * @return string|bool
     */
    private function formatRule(Rule $rule): string|bool
    {
        $field = $rule->getPropertyPath();

        return match ($rule->getOperator()) {
            Operator::EQUALS => "{$field}:=" . $this->quote($rule->getValue()),
            Operator::NOT_EQUALS => "{$field}:!=" . $this->quote($rule->getValue()),
            // All words must be present.
            Operator::CONTAINS => $this->formatWords($field, $rule->getValue(), '', Relation::AND, false),
            // Not all words are present: at least one word is missing.
            Operator::NOT_CONTAINS => $this->formatWords($field, $rule->getValue(), '!', Relation::OR, true),
        };
    }

    /**
     * Formats one clause per word in the value.
     *
     * @param string $field The field to filter on.
     * @param string $value The words.
     * @param string $operator The Typesense operator for each word.
     * @param Relation $relation How word clauses are combined.
     * @param bool $whenNoWords The result when the value contains no words.
     * @return string|bool
     */
    private function formatWords(string $field, string $value, string $operator, Relation $relation, bool $whenNoWords): string|bool
    {
        $words = $this->wordTokenizer->tokenize($value);

        if ($words === []) {
            return $whenNoWords;
        }

        // Words only contain letters, numbers and combining marks, so they need no backtick quoting.
        // Typesense parses "field:!word" as a word-level (non-exact) exclusion.
        $clauses = array_map(static fn(string $word) => "{$field}:{$operator}{$word}", $words);

        return $this->combine($clauses, $relation);
    }

    /**
     * Combines expressions with a relation, folding constant true/false expressions.
     *
     * @param array<string|bool> $expressions
     * @param Relation $relation
     * @return string|bool
     */
    private function combine(array $expressions, Relation $relation): string|bool
    {
        $isAnd     = $relation === Relation::AND;
        $absorbing = !$isAnd; // false absorbs AND, true absorbs OR.
        $strings   = [];

        foreach ($expressions as $expression) {
            if ($expression === $absorbing) {
                return $absorbing;
            }
            if (is_string($expression)) {
                $strings[] = $expression;
            }
        }

        if ($strings === []) {
            return $isAnd;
        }

        if (count($strings) === 1) {
            return $strings[0];
        }

        return '(' . implode($isAnd ? '&&' : '||', $strings) . ')';
    }

    /**
     * Quotes a value with backticks so that special characters are treated literally.
     * Typesense cannot escape backticks inside a quoted value, so they are removed.
     *
     * @param string $value
     * @return string
     */
    private function quote(string $value): string
    {
        return '`' . str_replace('`', '', $value) . '`';
    }
}
