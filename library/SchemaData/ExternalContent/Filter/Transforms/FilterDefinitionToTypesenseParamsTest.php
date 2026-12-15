<?php

namespace Municipio\SchemaData\ExternalContent\Filter\Transforms;

use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition as FilterDefinitionInterface;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Rule;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\RuleSet;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FilterDefinitionToTypesenseParamsTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testCanBeInstantiated()
    {
        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $this->assertInstanceOf(FilterDefinitionToTypesenseParams::class, $filterDefinitionToTypesenseParams);
    }

    #[TestDox('transform method returns string')]
    public function testTransformMethodReturnsString()
    {
        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $this->assertIsString($filterDefinitionToTypesenseParams->transform($this->getFilterDefinitionMock()));
    }

    #[TestDox('transform applies equals filter')]
    public function testTransformAppliesBasicExactMatchFilter()
    {
        $rule = new Rule('propertyName', 'propertyValue', Operator::EQUALS);
        $ruleSet = new RuleSet([$rule]);
        $filterDefinition = new FilterDefinition([$ruleSet]);

        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();

        $this->assertSame('propertyName:=`propertyValue`', $this->decode($filterDefinitionToTypesenseParams->transform($filterDefinition)));
    }

    #[TestDox('transform applies not equals filter')]
    public function testTransformAppliesBasicNotEqualFilter()
    {
        $rule = new Rule('propertyName', 'propertyValue', Operator::NOT_EQUALS);
        $ruleSet = new RuleSet([$rule]);
        $filterDefinition = new FilterDefinition([$ruleSet]);

        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $this->assertSame('propertyName:!=`propertyValue`', $this->decode($filterDefinitionToTypesenseParams->transform($filterDefinition)));
    }

    public function testTransformAppliesWordMatchFilters(): void
    {
        $definition = new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', 'closed', Operator::NOT_CONTAINS),
            ], Relation::AND),
        ]);
        $transformer = new FilterDefinitionToTypesenseParams();

        $result = $transformer->transform($definition);

        $this->assertSame('(name:art&&description:!closed)', $this->decode($result));
    }

    #[TestDox('transform applies multiple exact match filters and separates them with "&&" when relation is AND')]
    public function testTransformAppliesMultipleExactMatchFiltersAndSeparatesThemWithAnd()
    {
        $rule1 = new Rule('propertyName1', 'propertyValue1', Operator::EQUALS);
        $rule2 = new Rule('propertyName2', 'propertyValue2', Operator::EQUALS);
        $ruleSet = new RuleSet([$rule1, $rule2], Relation::AND);
        $filterDefinition = new FilterDefinition([$ruleSet]);

        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $transformed = $filterDefinitionToTypesenseParams->transform($filterDefinition);

        $this->assertSame('(propertyName1:=`propertyValue1`&&propertyName2:=`propertyValue2`)', $this->decode($transformed));
    }

    #[TestDox('transform applies || match filters to separate ruleSets')]
    public function testTransformAppliesOrMatchFiltersToSeparateRuleSets()
    {
        $rule1 = new Rule('propertyName1', 'propertyValue1', Operator::EQUALS);
        $ruleSet1 = new RuleSet([$rule1]);
        $rule2 = new Rule('propertyName2', 'propertyValue2', Operator::EQUALS);
        $ruleSet2 = new RuleSet([$rule2]);
        $filterDefinition = new FilterDefinition([$ruleSet1, $ruleSet2]);

        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $transformed = $filterDefinitionToTypesenseParams->transform($filterDefinition);

        $this->assertSame('(propertyName1:=`propertyValue1`||propertyName2:=`propertyValue2`)', $this->decode($transformed));
    }

    #[TestDox('transform applies || match filters when ruleSet relation is OR')]
    public function testTransformAppliesOrMatchFiltersWhenRuleSetRelationIsOr()
    {
        $ruleSet1 = new RuleSet([
            new Rule('propertyName1', 'propertyValue1', Operator::EQUALS),
            new Rule('propertyName2', 'propertyValue2', Operator::EQUALS),
        ], Relation::OR);

        $filterDefinition = new FilterDefinition([$ruleSet1]);

        $filterDefinitionToTypesenseParams = new FilterDefinitionToTypesenseParams();
        $transformed = $filterDefinitionToTypesenseParams->transform($filterDefinition);

        $this->assertSame('(propertyName1:=`propertyValue1`||propertyName2:=`propertyValue2`)', $this->decode($transformed));
    }

    #[TestDox('transform URL-encodes the filter so that && does not split the query string')]
    public function testTransformResultParsesAsSingleFilterByParameter(): void
    {
        $definition = new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', 'closed', Operator::NOT_CONTAINS),
                new Rule('category', 'A & B, C', Operator::EQUALS),
            ], Relation::AND),
        ]);

        $result = (new FilterDefinitionToTypesenseParams())->transform($definition);
        parse_str($result . '&page=1&q=*', $params);

        $this->assertSame(['filter_by', 'page', 'q'], array_keys($params));
        $this->assertSame('(name:art&&description:!closed&&category:=`A & B, C`)', $params['filter_by']);
    }

    #[TestDox('transform requires all words for CONTAINS and any missing word for NOT_CONTAINS')]
    public function testTransformExpandsMultipleWords(): void
    {
        $transformer = new FilterDefinitionToTypesenseParams();

        $contains = $transformer->transform(new FilterDefinition([
            new RuleSet([new Rule('name', 'Modern, art!', Operator::CONTAINS)]),
        ]));
        $notContains = $transformer->transform(new FilterDefinition([
            new RuleSet([new Rule('name', 'modern art', Operator::NOT_CONTAINS)]),
        ]));

        $this->assertSame('(name:Modern&&name:art)', $this->decode($contains));
        $this->assertSame('(name:!modern||name:!art)', $this->decode($notContains));
    }

    #[TestDox('transform removes backticks from quoted values')]
    public function testTransformRemovesBackticksFromValues(): void
    {
        $result = (new FilterDefinitionToTypesenseParams())->transform(new FilterDefinition([
            new RuleSet([new Rule('name', 'a`b', Operator::EQUALS)]),
        ]));

        $this->assertSame('name:=`ab`', $this->decode($result));
    }

    #[TestDox('word rules without words are folded: CONTAINS matches nothing, NOT_CONTAINS matches everything')]
    public function testTransformFoldsWordRulesWithoutWords(): void
    {
        $transformer = new FilterDefinitionToTypesenseParams();

        $andWithNotContains = $transformer->transform(new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', '!!!', Operator::NOT_CONTAINS),
            ], Relation::AND),
        ]));
        $orWithContains = $transformer->transform(new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', '!!!', Operator::CONTAINS),
            ], Relation::OR),
        ]));
        $orWithNotContains = $transformer->transform(new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', '!!!', Operator::NOT_CONTAINS),
            ], Relation::OR),
        ]));

        $this->assertSame('name:art', $this->decode($andWithNotContains));
        $this->assertSame('name:art', $this->decode($orWithContains));
        $this->assertSame('', $orWithNotContains);
    }

    #[TestDox('transform throws when the filter can never match')]
    public function testTransformThrowsWhenFilterNeverMatches(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new FilterDefinitionToTypesenseParams())->transform(new FilterDefinition([
            new RuleSet([new Rule('name', '!!!', Operator::CONTAINS)]),
        ]));
    }

    /**
     * Decodes the filter_by value of a transform result.
     */
    private function decode(string $result): string
    {
        $this->assertStringStartsWith('filter_by=', $result);
        return rawurldecode(substr($result, strlen('filter_by=')));
    }

    private function getFilterDefinitionMock(): FilterDefinitionInterface|MockObject
    {
        return $this->createMock(FilterDefinitionInterface::class);
    }

    #[TestDox('rule groups combine inclusions and exclusions: all rules in a group, any group')]
    public function testRuleGroupsCombineInclusionsAndExclusions(): void
    {
        $excludeCancelled = new Rule('name', 'cancelled', Operator::NOT_CONTAINS);
        $definition = new FilterDefinition([
            new RuleSet([new Rule('type', 'Event', Operator::EQUALS), $excludeCancelled], Relation::AND),
            new RuleSet([new Rule('type', 'Exhibition', Operator::EQUALS), $excludeCancelled], Relation::AND),
        ]);

        $this->assertSame(
            '((type:=`Event`&&name:!cancelled)||(type:=`Exhibition`&&name:!cancelled))',
            $this->decode((new FilterDefinitionToTypesenseParams())->transform($definition))
        );
    }
}
