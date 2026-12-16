<?php

namespace Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;

interface FilterDefinition
{
    /**
     * Get the rulesets to apply.
     *
     * @return RuleSet[]
     */
    public function getRuleSets(): array;

    /**
     * Get the relation to use between rule sets.
     *
     * @return Relation
     */
    public function getRelation(): Relation;
}
