<?php

namespace Municipio\SchemaData\ExternalContent\Config;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\Acf\FilterRulesValue;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class SourceConfigFactoryTest extends TestCase
{
    #[TestDox('Class exists')]
    public function testClassExists()
    {
        $this->assertTrue(class_exists('Municipio\SchemaData\ExternalContent\Config\SourceConfigFactory'));
    }

    #[TestDox('create returns an array')]
    public function testCreateReturnsAnArray()
    {
        $factory = new SourceConfigFactory($this->getSchemaDataConfig(), new FakeWpService());
        $this->assertIsArray($factory->create());
    }

    #[TestDox('ACF json file exists')]
    public function testAcfConfig()
    {
        $acfJsonFile = __DIR__ . '/../../../AcfFields/json/external-content-settings.json';

        $this->assertFileExists($acfJsonFile);
    }

    #[TestDox('ACF json file contains repeater field with expected name')]
    public function testAcfConfigContainsRepeaterField()
    {
        $json = $this->getAcfFields();

        $fields = $json[0]['fields'];

        $this->assertEquals('external_content_sources', $fields[0]['name']);
        $this->assertEquals('repeater', $fields[0]['type']);
    }

    #[TestDox('ACF json repeater field contains expected sub fields')]
    public function testAcfConfigContainsExpectedSubFields()
    {
        $json = $this->getAcfFields();

        $fields = $json[0]['fields'];

        $subFieldNames = array_map(fn($subField) => $subField['name'], $fields[0]['sub_fields']);

        $this->assertContains('post_type', $subFieldNames);
        $this->assertContains('source_type', $subFieldNames);
        $this->assertContains('source_json_file_path', $subFieldNames);
        $this->assertContains('source_typesense_api_key', $subFieldNames);
        $this->assertContains('source_typesense_protocol', $subFieldNames);
        $this->assertContains('source_typesense_host', $subFieldNames);
        $this->assertContains('source_typesense_port', $subFieldNames);
        $this->assertContains('source_typesense_collection', $subFieldNames);
        $this->assertContains('automatic_import_schedule', $subFieldNames);
        $this->assertContains('filters', $subFieldNames);
        $this->assertNotContains('rules', $subFieldNames);
        $this->assertNotContains('rules_relation', $subFieldNames);
    }

    #[TestDox('create returns an empty array if no rows are found')]
    public function testCreateReturnsAnEmptyArrayIfNoRowsAreFound()
    {
        $getOption = fn($option, $default) => $option === 'external_content_sources' ? '0' : $default;
        $wpService = new FakeWpService(['getOption' => $getOption]);
        $factory = new SourceConfigFactory($this->getSchemaDataConfig(), $wpService);

        $this->assertEmpty($factory->create());
    }

    #[TestDox('expected options are fetched')]
    public function testExpectedOptionsAreFetched()
    {
        $getOption = fn($option, $default) => $option === 'options_external_content_sources' ? '1' : $default;
        $getOptions = fn($options) => $this->getTestAcfData();
        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => $getOptions]);

        @(new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create();

        $this->assertEquals(
            [
                'options_external_content_sources_0_post_type',
                'options_external_content_sources_0_automatic_import_schedule',
                'options_external_content_sources_0_source_type',
                'options_external_content_sources_0_source_json_file_path',
                'options_external_content_sources_0_source_typesense_api_key',
                'options_external_content_sources_0_source_typesense_protocol',
                'options_external_content_sources_0_source_typesense_host',
                'options_external_content_sources_0_source_typesense_port',
                'options_external_content_sources_0_source_typesense_collection',
                'options_external_content_sources_0_filters',
            ],
            $wpService->methodCalls['getOptions'][0][0],
        );
        $this->assertCount(1, $wpService->methodCalls['getOptions']);
    }

    #[TestDox('array of SourceConfigInterface objects are returned')]
    public function testReturnsExpectedSourceConfigObjects()
    {
        $getOption = fn($option, $default) => $option === 'options_external_content_sources' ? '1' : $default;
        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => fn($options) => $this->getTestAcfData()]);

        $sourceConfigs = (new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create();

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
        $options = [
            'options_external_content_sources_0_filters' => [
                [
                    ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event'],
                    ['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'cancelled'],
                ],
                [
                    ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'ExhibitionEvent'],
                    ['property_path' => '', 'operator' => 'EQUALS', 'value' => 'incomplete rules are skipped'],
                ],
            ],
        ];
        $getOption = fn($option, $default) => $option === 'options_external_content_sources' ? '1' : $default;
        $getOptions = fn($names) => array_intersect_key($options, array_flip($names));
        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => $getOptions]);

        $definition = (new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create()[0]->getFilterDefinition();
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
        $getOption = fn($option, $default) => $option === 'options_external_content_sources' ? '1' : $default;
        $getOptions = fn($names) => ['options_external_content_sources_0_post_type' => 'test_post_type'];
        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => $getOptions]);

        $sourceConfigs = (new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create();

        $this->assertSame([], $sourceConfigs[0]->getFilterDefinition()->getRuleSets());
        $this->assertCount(1, $wpService->methodCalls['getOptions']);
    }

    #[TestDox('legacy rules are used until the upgrade has stored filter groups')]
    public function testLegacyRulesAreUsedWhenFiltersAreMissing(): void
    {
        $options = [
            'options_external_content_sources'                          => '2',
            'options_external_content_sources_0_rules'                  => '2',
            'options_external_content_sources_0_rules_relation'         => 'AND',
            'options_external_content_sources_0_rules_0_property_path'  => '@type',
            'options_external_content_sources_0_rules_0_operator'       => 'EQUALS',
            'options_external_content_sources_0_rules_0_value'          => 'Event',
            'options_external_content_sources_0_rules_1_property_path'  => 'name',
            'options_external_content_sources_0_rules_1_operator'       => 'NOT_CONTAINS',
            'options_external_content_sources_0_rules_1_value'          => 'cancelled',
            'options_external_content_sources_1_rules'                  => '1',
            'options_external_content_sources_1_rules_0_property_path'  => 'ignored',
            'options_external_content_sources_1_filters'                => [],
        ];
        $getOption = fn($option, $default) => $options[$option] ?? $default;
        // Like get_options(), missing options are false.
        $getOptions = fn($names) => array_map(fn($name) => $options[$name] ?? false, array_combine($names, $names));
        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => $getOptions]);

        $sourceConfigs = (new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create();
        $ruleSets = $sourceConfigs[0]->getFilterDefinition()->getRuleSets();

        $this->assertCount(2, $ruleSets);
        $this->assertSame('@type', $ruleSets[0]->getRules()[0]->getPropertyPath());
        $this->assertSame(Operator::NOT_CONTAINS, $ruleSets[1]->getRules()[0]->getOperator());
        $this->assertSame([], $sourceConfigs[1]->getFilterDefinition()->getRuleSets(), 'Saved filters win over legacy rules.');
    }

    #[TestDox('a filter group without rules becomes an empty rule set')]
    public function testFilterGroupWithoutRulesBecomesEmptyRuleSet(): void
    {
        $definition = (new SourceConfigFactory($this->getSchemaDataConfig(), new FakeWpService()))
            ->getFilterDefinitionFromNamedSettings([[]]);

        $this->assertCount(1, $definition->getRuleSets());
        $this->assertSame([], $definition->getRuleSets()[0]->getRules());
    }

    #[TestDox('returned $sourceConfig contains schema type')]
    public function testReturnedSourceConfigContainsSchemaType()
    {
        $getOption = fn($option, $default) => $option === 'options_external_content_sources' ? '1' : $default;
        $getOptions = fn($options) => ['options_external_content_sources_0_post_type' => 'test_post_type'];

        $wpService = new FakeWpService(['getOption' => $getOption, 'getOptions' => $getOptions]);

        $sourceConfigs = (new SourceConfigFactory($this->getSchemaDataConfig(), $wpService))->create();
        $this->assertEquals('test_schema_type', $sourceConfigs[0]->getSchemaType());
    }

    public function testWordOperatorsAreAvailableInSettingsAndMappedToRules(): void
    {
        $factory = new SourceConfigFactory($this->getSchemaDataConfig(), new FakeWpService());

        foreach (['CONTAINS' => Operator::CONTAINS, 'NOT_CONTAINS' => Operator::NOT_CONTAINS] as $name => $operator) {
            $definition = $factory->getFilterDefinitionFromNamedSettings([
                [['property_path' => 'name', 'value' => 'art', 'operator' => $name]],
            ]);

            $this->assertContains($name, FilterRulesValue::OPERATORS);
            $this->assertSame($operator, $definition->getRuleSets()[0]->getRules()[0]->getOperator());
        }
    }

    public function testPhpAndJsonFieldsAreIdentical(): void
    {
        $script = <<<'PHP'
            function __($text, $domain = '') { return $text; }
            function acf_add_local_field_group($group) { $GLOBALS['fieldGroup'] = $group; }
            require $argv[1];
            echo json_encode($GLOBALS['fieldGroup'], JSON_THROW_ON_ERROR);
            PHP;
        $process = proc_open(
            [PHP_BINARY, '-r', $script, __DIR__ . '/../../../AcfFields/php/external-content-settings.php'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $this->assertIsResource($process);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $this->assertSame(0, $exitCode, $errors);
        $phpGroup = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        $jsonGroup = $this->getAcfFields()[0];
        $this->assertSame($jsonGroup['fields'], $phpGroup['fields']);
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

    private function getAcfFields(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../../../AcfFields/json/external-content-settings.json'), true);
    }

    private function getTestAcfData(): array
    {
        return [
            'options_external_content_sources_0_post_type' => 'test_post_type',
            'options_external_content_sources_0_automatic_import_schedule' => 'test_schedule',
            'options_external_content_sources_0_taxonomies' => '1',
            'options_external_content_sources_0_source_type' => 'test_source_type',
            'options_external_content_sources_0_source_json_file_path' => 'test_json_file_path',
            'options_external_content_sources_0_source_typesense_api_key' => 'test_api_key',
            'options_external_content_sources_0_source_typesense_protocol' => 'test_protocol',
            'options_external_content_sources_0_source_typesense_host' => 'test_host',
            'options_external_content_sources_0_source_typesense_port' => 'test_port',
            'options_external_content_sources_0_source_typesense_collection' => 'test_collection',
            'options_external_content_sources_0_filters' => [
                [['property_path' => 'test_property_path', 'operator' => 'test_operator', 'value' => 'test_value']],
            ],
        ];
    }
}
