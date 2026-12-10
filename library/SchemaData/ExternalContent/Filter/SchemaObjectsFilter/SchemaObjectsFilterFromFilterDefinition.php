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
        $ruleMatcher = new RuleMatcher();
        $results = [];
        foreach ($ruleSets as $ruleSet) {
            $relation = method_exists($ruleSet, 'getRelation') ? $ruleSet->getRelation() : null;
            $rules = $ruleSet->getRules();
            $filtered = array_filter($schemaObjects, static function ($schemaObject) use ($rules, $relation, $getValueByPathFromArray, $ruleMatcher) {
                $isOr = $relation === null || $relation === Relation::OR;
                foreach ($rules as $rule) {
                    $value = $getValueByPathFromArray->getValueByPath($schemaObject->toArray(), $rule->getPropertyPath());
                    if ($ruleMatcher->matches($value, $rule) === $isOr) {
                        return $isOr;
                    }
                }
                return !$isOr;
            });
            foreach ($filtered as $obj) {
                $results[spl_object_hash($obj)] = $obj;
            }
        }
        return array_values($results);
    }
}
