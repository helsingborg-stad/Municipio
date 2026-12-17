<?php

namespace Municipio\SchemaData\ExternalContent\Config;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\Acf\FilterRulesValue;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class SourceConfigFactoryTest extends TestCase
{
    #[TestDox('create returns an empty array if no post type has a source')]
    public function testCreateReturnsAnEmptyArrayIfNoSourcesAreFound()
    {
        $factory = $this->factory(['test_post_type' => ['schema_type' => 'Event']]);

        $this->assertSame([], $factory->create());
    }

    #[TestDox('array of SourceConfigInterface objects are returned')]
    public function testReturnsExpectedSourceConfigObjects()
    {
        $sourceConfigs = $this->factory(['test_post_type' => $this->getTestSettings()])->create();

        $this->assertEquals('test_post_type', $sourceConfigs[0]->getPostType());
        $this->assertEquals('test_schedule', $sourceConfigs[0]->getAutomaticImportSchedule());
        $this->assertEquals('test_source_type', $sourceConfigs[0]->getSourceType());
        $this->assertEquals('test_json_file_path', $sourceConfigs[0]->getSourceJsonFilePath());
        $this->assertEquals('test_api_key', $sourceConfigs[0]->getSourceTypesenseApiKey());
        $this->assertEquals('test_protocol', $sourceConfigs[0]->getSourceTypesenseProtocol());
        $this->assertEquals('test_host', $sourceConfigs[0]->getSourceTypesenseHost());
        $this->assertEquals('test_port', $sourceConfigs[0]->getSourceTypesensePort());
        $this->assertEquals('test_collection', $sourceConfigs[0]->getSourceTypesenseCollection());
        $this->assertEquals('test_property_path', $sourceConfigs[0]->getFilterDefinition()->getRuleSets()[0]->getRules()[0]->getPropertyPath());
        $this->assertEquals(Operator::EQUALS, $sourceConfigs[0]->getFilterDefinition()->getRuleSets()[0]->getRules()[0]->getOperator());
        $this->assertEquals('test_value', $sourceConfigs[0]->getFilterDefinition()->getRuleSets()[0]->getRules()[0]->getValue());
    }

    #[TestDox('each filter group becomes a rule set where any rule may match, and every group must match')]
    public function testFilterGroupsBecomeRuleSetsWithAndRelation(): void
    {
        $filters = [
            [
                ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event'],
                ['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'cancelled'],
            ],
            [
                ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'ExhibitionEvent'],
                ['property_path' => '', 'operator' => 'EQUALS', 'value' => 'incomplete rules are skipped'],
            ],
        ];

        $definition = $this->factory(['test_post_type' => ['schema_type' => 'Event', 'source_type' => 'json', 'filters' => $filters]])
            ->create()[0]
            ->getFilterDefinition();
        $ruleSets = $definition->getRuleSets();

        $this->assertSame(Relation::AND, $definition->getRelation());

        $this->assertCount(2, $ruleSets);
        $this->assertSame(Relation::OR, $ruleSets[0]->getRelation());
        $this->assertSame(Relation::OR, $ruleSets[1]->getRelation());
        $this->assertSame(['@type', 'name'], array_map(fn($rule) => $rule->getPropertyPath(), $ruleSets[0]->getRules()));
        $this->assertSame(Operator::NOT_CONTAINS, $ruleSets[0]->getRules()[1]->getOperator());
        $this->assertSame('ExhibitionEvent', $ruleSets[1]->getRules()[0]->getValue());
        $this->assertCount(1, $ruleSets[1]->getRules());
    }

    #[TestDox('a source without filter groups gets a filter definition without rule sets')]
    public function testSourceWithoutFilterGroupsHasNoRuleSets(): void
    {
        $sourceConfigs = $this->factory(['test_post_type' => ['schema_type' => 'Event', 'source_type' => 'json']])->create();

        $this->assertSame([], $sourceConfigs[0]->getFilterDefinition()->getRuleSets());
    }

    #[TestDox('a filter group without rules becomes an empty rule set')]
    public function testFilterGroupWithoutRulesBecomesEmptyRuleSet(): void
    {
        $definition = $this->factory()->getFilterDefinitionFromNamedSettings([[]]);

        $this->assertCount(1, $definition->getRuleSets());
        $this->assertSame([], $definition->getRuleSets()[0]->getRules());
    }

    #[TestDox('returned $sourceConfig contains schema type')]
    public function testReturnedSourceConfigContainsSchemaType()
    {
        $sourceConfigs = $this->factory(['test_post_type' => ['schema_type' => 'Event', 'source_type' => 'json']])->create();

        $this->assertEquals('test_schema_type', $sourceConfigs[0]->getSchemaType());
    }

    public function testWordOperatorsAreAvailableInSettingsAndMappedToRules(): void
    {
        $factory = $this->factory();

        foreach (['CONTAINS' => Operator::CONTAINS, 'NOT_CONTAINS' => Operator::NOT_CONTAINS] as $name => $operator) {
            $definition = $factory->getFilterDefinitionFromNamedSettings([
                [['property_path' => 'name', 'value' => 'art', 'operator' => $name]],
            ]);

            $this->assertContains($name, FilterRulesValue::OPERATORS);
            $this->assertSame($operator, $definition->getRuleSets()[0]->getRules()[0]->getOperator());
        }
    }

    private function factory(array $settings = []): SourceConfigFactory
    {
        return new SourceConfigFactory($this->getSchemaDataConfig(), new FakePostTypeSettingsRepository($settings));
    }

    private function getSchemaDataConfig(): SchemaDataConfigInterface
    {
        return new class implements SchemaDataConfigInterface {
            public function getEnabledPostTypes(): array
            {
                return ['test_post_type'];
            }

            public function tryGetSchemaTypeFromPostType(string $postType): null|string
            {
                return 'test_schema_type';
            }
        };
    }

    private function getTestSettings(): array
    {
        return [
            'schema_type' => 'Event',
            'automatic_import_schedule' => 'test_schedule',
            'source_type' => 'test_source_type',
            'source_json_file_path' => 'test_json_file_path',
            'source_typesense_api_key' => 'test_api_key',
            'source_typesense_protocol' => 'test_protocol',
            'source_typesense_host' => 'test_host',
            'source_typesense_port' => 'test_port',
            'source_typesense_collection' => 'test_collection',
            'filters' => [
                [['property_path' => 'test_property_path', 'operator' => 'test_operator', 'value' => 'test_value']],
            ],
        ];
    }
}
