<?php

namespace Municipio\SchemaData\ExternalContent\Filter\SchemaObjectsFilter;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\GetValueByPathFromArray\GetValueByPathFromArray;

/**
 * Class SchemaObjectsFilterFromFilterDefinition
 */
class SchemaObjectsFilterFromFilterDefinition implements SchemaObjectsFilterInterface
{
    /**
     * SchemaObjectsFilterFromFilterDefinition constructor.
     *
     * @param FilterDefinition $filterDefinition
     */
    public function __construct(
        private FilterDefinition $filterDefinition,
    ) {}

    /**
     * @inheritDoc
     */
    public function filter(array $schemaObjects): array
    {
        $ruleSets = array_filter(
            $this->filterDefinition->getRuleSets(),
            static fn($ruleSet) => $ruleSet->getRules() !== [],
        );

        // Without any rules there is nothing to filter by, so every object matches.
        if ($ruleSets === []) {
            return array_values($schemaObjects);
        }

        $getValueByPathFromArray = new GetValueByPathFromArray();
        $ruleMatcher             = new RuleMatcher();
        $isAnd                   = $this->filterDefinition->getRelation() === Relation::AND;

        $matchesRuleSet = static function (array $data, $ruleSet) use ($getValueByPathFromArray, $ruleMatcher): bool {
            $relation = method_exists($ruleSet, 'getRelation') ? $ruleSet->getRelation() : null;
            $isOr     = $relation === null || $relation === Relation::OR;
            foreach ($ruleSet->getRules() as $rule) {
                $value = $getValueByPathFromArray->getValueByPath($data, $rule->getPropertyPath());
                if ($ruleMatcher->matches($value, $rule) === $isOr) {
                    return $isOr;
                }
            }
            return !$isOr;
        };

        // An object matches all rule sets (AND) or at least one rule set (OR).
        return array_values(array_filter($schemaObjects, static function ($schemaObject) use ($ruleSets, $isAnd, $matchesRuleSet) {
            $data = $schemaObject->toArray();
            foreach ($ruleSets as $ruleSet) {
                if ($matchesRuleSet($data, $ruleSet) !== $isAnd) {
                    return !$isAnd;
                }
            }
            return $isAnd;
        }));
    }
}
