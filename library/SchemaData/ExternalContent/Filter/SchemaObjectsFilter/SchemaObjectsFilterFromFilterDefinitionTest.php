<?php

namespace Municipio\SchemaData\ExternalContent\Filter\SchemaObjectsFilter;

use Municipio\Schema\Schema;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Rule;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\RuleSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class SchemaObjectsFilterFromFilterDefinitionTest extends TestCase
{
    #[TestDox('class can be instantiated')]
    public function testCanBeInstantiated()
    {
        $schemaObjectsFilterFromFilterDefinition = new SchemaObjectsFilterFromFilterDefinition(new FilterDefinition([]));
        $this->assertInstanceOf(SchemaObjectsFilterFromFilterDefinition::class, $schemaObjectsFilterFromFilterDefinition);
    }

    #[TestDox('the transform result can be used to filter an array of schema objects')]
    public function testTransformResultCanBeUsedToFilterAnArrayOfSchemaObjects()
    {
        $schemaObjects = [Schema::thing()->name('Foo'), Schema::thing()->name('Bar'), Schema::thing()->name('Baz')];
        $filterDefinition = new FilterDefinition([new RuleSet([new Rule('name', 'Foo', Operator::EQUALS)])]);
        $schemaObjectsFilter = new SchemaObjectsFilterFromFilterDefinition($filterDefinition);

        $this->assertEquals([Schema::thing()->name('Foo')], $schemaObjectsFilter->filter($schemaObjects));
    }

    #[TestDox('a filter definition without any rules keeps every schema object')]
    #[DataProvider('filterDefinitionsWithoutRules')]
    public function testFilterDefinitionWithoutRulesKeepsEverySchemaObject(FilterDefinition $filterDefinition): void
    {
        $schemaObjects = [Schema::thing()->name('Foo'), Schema::thing()->name('Bar')];
        $schemaObjectsFilter = new SchemaObjectsFilterFromFilterDefinition($filterDefinition);

        $this->assertSame($schemaObjects, $schemaObjectsFilter->filter($schemaObjects));
    }

    /**
     * @return array<string, array{FilterDefinition}> Filter definitions that have no rules.
     */
    public static function filterDefinitionsWithoutRules(): array
    {
        return [
            'no rule sets' => [new FilterDefinition([])],
            'rule set without rules (OR)' => [new FilterDefinition([new RuleSet([], Relation::OR)])],
            'rule set without rules (AND)' => [new FilterDefinition([new RuleSet([], Relation::AND)])],
        ];
    }

    #[TestDox('rule sets without rules are ignored when other rule sets have rules')]
    public function testRuleSetsWithoutRulesAreIgnoredWhenOtherRuleSetsHaveRules(): void
    {
        $schemaObjects = [Schema::thing()->name('Foo'), Schema::thing()->name('Bar')];
        $schemaObjectsFilter = new SchemaObjectsFilterFromFilterDefinition(new FilterDefinition([
            new RuleSet([]),
            new RuleSet([new Rule('name', 'Foo', Operator::EQUALS)]),
        ]));

        $this->assertSame([$schemaObjects[0]], $schemaObjectsFilter->filter($schemaObjects));
    }

    #[TestDox('filter definition with multiple rules in a ruleset respects the provided ruleset operator (OR)')]
    public function testDefaultFilterBehaviorIsToUseDisjunctionBetweenRulesets()
    {
        $schemaObjects = [
            Schema::thing()->name('Foo')->description('First'),
            Schema::thing()->name('Bar')->description('Second'),
            Schema::thing()->name('Baz')->description('Third'),
        ];
        $filterDefinition = new FilterDefinition([
            new RuleSet([new Rule('name', 'Foo', Operator::EQUALS), new Rule('description', 'Third', Operator::EQUALS)], Relation::OR),
        ]);
        $schemaObjectsFilter = new SchemaObjectsFilterFromFilterDefinition($filterDefinition);

        $this->assertEquals(
            [
                Schema::thing()->name('Foo')->description('First'),
                Schema::thing()->name('Baz')->description('Third'),
            ],
            $schemaObjectsFilter->filter($schemaObjects),
        );
    }

    #[TestDox('filter definition with multiple rules in a ruleset respects the provided ruleset operator (AND)')]
    public function testFilterBehaviorWithMultipleRulesInARulesetIsConjunction()
    {
        $schemaObjects = [
            Schema::thing()->name('Foo')->description('First'),
            Schema::thing()->name('Foo')->description('Second'),
            Schema::thing()->name('Baz')->description('Third'),
        ];
        $filterDefinition = new FilterDefinition([
            new RuleSet([
                new Rule('name', 'Foo', Operator::EQUALS),
                new Rule('description', 'Second', Operator::EQUALS),
            ], Relation::AND),
        ]);
        $schemaObjectsFilter = new SchemaObjectsFilterFromFilterDefinition($filterDefinition);

        $this->assertEquals(
            [
                Schema::thing()->name('Foo')->description('Second'),
            ],
            $schemaObjectsFilter->filter($schemaObjects),
        );
    }

    /**
     * @param Operator $operator The operator to test.
     * @param string $query The search words.
     * @param mixed $value The property value.
     * @param bool $expected Whether the object matches.
     */
    #[DataProvider('wordMatchingCases')]
    public function testWordOperatorsMatchWholeWords(Operator $operator, string $query, mixed $value, bool $expected): void
    {
        $object = Schema::thing()->setProperty('name', $value);
        $filter = new SchemaObjectsFilterFromFilterDefinition(
            new FilterDefinition([new RuleSet([new Rule('name', $query, $operator)])])
        );

        $result = $filter->filter([$object]);

        $this->assertSame($expected ? [$object] : [], $result);
    }

    /**
     * @return array<string, array{Operator, string, mixed, bool}> Word matching cases.
     */
    public static function wordMatchingCases(): array
    {
        return [
            'case insensitive word' => [Operator::CONTAINS, 'art', 'Modern ART!', true],
            'unicode case insensitive' => [Operator::CONTAINS, 'ÄPPLE', 'Ett äpple', true],
            'not substring' => [Operator::CONTAINS, 'art', 'party', false],
            'all words in any order' => [Operator::CONTAINS, 'art modern', 'Modern art museum', true],
            'missing query word' => [Operator::CONTAINS, 'art modern', 'Modern museum', false],
            'array element match' => [Operator::CONTAINS, 'art', ['music', 'Modern art'], true],
            'array elements do not combine' => [Operator::CONTAINS, 'modern art', ['modern', 'art'], false],
            'negative match' => [Operator::NOT_CONTAINS, 'art', 'Modern art', false],
            'negative substring' => [Operator::NOT_CONTAINS, 'art', 'party', true],
            'negative array' => [Operator::NOT_CONTAINS, 'art', ['music', 'art'], false],
            'non-string value' => [Operator::CONTAINS, 'art', 42, false],
            'empty query' => [Operator::CONTAINS, '', 'art', false],
        ];
    }

    public function testWordOperatorsWorkWithAndAndOrRelations(): void
    {
        $objects = [
            Schema::thing()->name('Modern art')->description('Open'),
            Schema::thing()->name('Modern art')->description('Closed'),
            Schema::thing()->name('Music')->description('Open'),
        ];
        $filter = new SchemaObjectsFilterFromFilterDefinition(new FilterDefinition([
            new RuleSet([
                new Rule('name', 'art', Operator::CONTAINS),
                new Rule('description', 'closed', Operator::NOT_CONTAINS),
            ], Relation::AND),
            new RuleSet([new Rule('name', 'Music', Operator::EQUALS)], Relation::OR),
        ]));

        $result = $filter->filter($objects);

        $this->assertSame([$objects[0], $objects[2]], $result);
    }

    public function testNotEqualsMatchesDifferentValues(): void
    {
        $objects = [Schema::thing()->name('Foo'), Schema::thing()->name('Bar')];
        $filter = new SchemaObjectsFilterFromFilterDefinition(
            new FilterDefinition([new RuleSet([new Rule('name', 'Foo', Operator::NOT_EQUALS)])])
        );

        $result = $filter->filter($objects);

        $this->assertSame([$objects[1]], $result);
    }

    public function testWordOperatorsHandleMissingProperties(): void
    {
        $object = Schema::thing()->name('Music');
        $filter = new SchemaObjectsFilterFromFilterDefinition(
            new FilterDefinition([new RuleSet([new Rule('description', 'art', Operator::NOT_CONTAINS)])])
        );

        $result = $filter->filter([$object]);

        $this->assertSame([$object], $result);
    }

    public function testWordOperatorsDoNotMatchInsideNestedObjects(): void
    {
        $object = Schema::thing()->setProperty('location', Schema::place()->name('Art museum'));
        $filterBy = fn(string $path, string $query) => (new SchemaObjectsFilterFromFilterDefinition(
            new FilterDefinition([new RuleSet([new Rule($path, $query, Operator::CONTAINS)])])
        ))->filter([$object]);

        $this->assertSame([], $filterBy('location', 'Place'));
        $this->assertSame([], $filterBy('location', 'art'));
        $this->assertSame([$object], $filterBy('location.name', 'art'));
    }

    public function testWordOperatorsRejectInvalidUtf8(): void
    {
        $object = Schema::thing()->name('Art');
        $filter = new SchemaObjectsFilterFromFilterDefinition(
            new FilterDefinition([new RuleSet([new Rule('name', "\xff", Operator::CONTAINS)])])
        );

        $this->expectException(\InvalidArgumentException::class);
        $filter->filter([$object]);
    }

    #[TestDox('rule groups combine inclusions and exclusions: any rule in a group, every group')]
    public function testRuleGroupsCombineInclusionsAndExclusions(): void
    {
        $filter = new SchemaObjectsFilterFromFilterDefinition(new FilterDefinition([
            new RuleSet([
                new Rule('description', 'Event', Operator::EQUALS),
                new Rule('description', 'Exhibition', Operator::EQUALS),
            ], Relation::OR),
            new RuleSet([new Rule('name', 'cancelled', Operator::NOT_CONTAINS)], Relation::OR),
        ], Relation::AND));
        $event = Schema::thing()->name('Concert')->description('Event');
        $cancelledEvent = Schema::thing()->name('Concert (cancelled)')->description('Event');
        $exhibition = Schema::thing()->name('Paintings')->description('Exhibition');
        $cancelledExhibition = Schema::thing()->name('Cancelled sculptures')->description('Exhibition');
        $other = Schema::thing()->name('Other')->description('Course');

        $this->assertSame(
            [$event, $exhibition],
            $filter->filter([$event, $cancelledEvent, $exhibition, $cancelledExhibition, $other])
        );
    }

    #[TestDox('rule sets are combined with OR by default and keep the objects in their original order')]
    public function testRuleSetsAreCombinedWithOrByDefault(): void
    {
        $foo = Schema::thing()->name('Foo');
        $bar = Schema::thing()->name('Bar');
        $baz = Schema::thing()->name('Baz');
        $filter = new SchemaObjectsFilterFromFilterDefinition(new FilterDefinition([
            new RuleSet([new Rule('name', 'Baz', Operator::EQUALS)]),
            new RuleSet([new Rule('name', 'Foo', Operator::EQUALS)]),
        ]));

        $this->assertSame([$foo, $baz], $filter->filter([$foo, $bar, $baz]));
    }
}
