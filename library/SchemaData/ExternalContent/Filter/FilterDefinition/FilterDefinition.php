<?php

namespace Municipio\SchemaData\ExternalContent\Filter\FilterDefinition;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition as FilterDefinitionInterface;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\RuleSet;

/**
 * Class FilterDefinition
 *
 * Basic implementation of the FilterInterface.
 */
class FilterDefinition implements FilterDefinitionInterface
{
    /**
     * Filter constructor.
     *
     * @param RuleSet[] $ruleSets
     * @param Relation $relation The relation to use between rule sets.
     */
    public function __construct(private array $ruleSets, private Relation $relation = Relation::OR)
    {
    }

    /**
     * @inheritDoc
     */
    public function getRuleSets(): array
    {
        return $this->ruleSets;
    }

    /**
     * @inheritDoc
     */
    public function getRelation(): Relation
    {
        return $this->relation;
    }
}
