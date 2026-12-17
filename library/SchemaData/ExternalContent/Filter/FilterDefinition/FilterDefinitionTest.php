<?php

namespace Municipio\SchemaData\ExternalContent\Filter\FilterDefinition;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\RuleSet;
use PHPUnit\Framework\TestCase;

class FilterDefinitionTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testCanBeInstantiated()
    {
        $filterDefinition = new FilterDefinition($this->getArrayOfRuleSets());
        $this->assertInstanceOf(FilterDefinition::class, $filterDefinition);
    }

    #[TestDox('getRuleSets() returns provided ruleSets')]
    public function testGetRuleSetsReturnsRuleSets()
    {
        $ruleSets         = $this->getArrayOfRuleSets(2);
        $filterDefinition = new FilterDefinition($ruleSets);
        $this->assertCount(2, $filterDefinition->getRuleSets());
    }

    #[TestDox('getRelation() returns OR by default and the provided relation otherwise')]
    public function testGetRelation()
    {
        $this->assertSame(Relation::OR, (new FilterDefinition([]))->getRelation());
        $this->assertSame(Relation::AND, (new FilterDefinition([], Relation::AND))->getRelation());
    }

    private function getArrayOfRuleSets(int $nbrOfRuleSetsInArray = 1): array
    {
        return array_fill(0, $nbrOfRuleSetsInArray, $this->createMock(RuleSet::class));
    }
}
