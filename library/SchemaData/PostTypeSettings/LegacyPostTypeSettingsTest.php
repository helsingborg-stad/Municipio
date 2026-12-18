<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class LegacyPostTypeSettingsTest extends TestCase
{
    #[TestDox('returns nothing when there are no legacy settings')]
    public function testReturnsNothingWithoutLegacySettings(): void
    {
        $this->assertSame([], (new LegacyPostTypeSettings($this->service([])))->get());
    }

    #[TestDox('schema types and sources are combined by post type')]
    public function testCombinesSchemaTypesAndSources(): void
    {
        $settings = (new LegacyPostTypeSettings($this->service([
            'options_post_type_schema_types'                     => '2',
            'options_post_type_schema_types_0_post_type'         => 'event',
            'options_post_type_schema_types_0_schema_type'       => 'Event',
            'options_post_type_schema_types_1_post_type'         => 'place',
            'options_post_type_schema_types_1_schema_type'       => 'Place',
            'options_external_content_sources'                   => '1',
            'options_external_content_sources_0_post_type'       => 'event',
            'options_external_content_sources_0_source_type'     => 'json',
            'options_external_content_sources_0_source_json_file_path' => '/events.json',
            'options_external_content_sources_0_filters'         => [],
        ])))->get();

        $this->assertSame([
            'event' => ['schema_type' => 'Event', 'source_type' => 'json', 'source_json_file_path' => '/events.json', 'filters' => []],
            'place' => ['schema_type' => 'Place'],
        ], $settings);
    }

    #[TestDox('only the first row of a post type is used, and rows without a post type are skipped')]
    public function testFirstRowOfPostTypeIsUsed(): void
    {
        $settings = (new LegacyPostTypeSettings($this->service([
            'options_post_type_schema_types'               => '3',
            'options_post_type_schema_types_0_post_type'   => '',
            'options_post_type_schema_types_0_schema_type' => 'Thing',
            'options_post_type_schema_types_1_post_type'   => 'event',
            'options_post_type_schema_types_1_schema_type' => 'Event',
            'options_post_type_schema_types_2_post_type'   => 'event',
            'options_post_type_schema_types_2_schema_type' => 'ExhibitionEvent',
        ])))->get();

        $this->assertSame(['event' => ['schema_type' => 'Event']], $settings);
    }

    #[TestDox('legacy filter rules are used until the V75 upgrade has stored filter groups')]
    public function testLegacyRulesAreUsedWhenFiltersAreMissing(): void
    {
        $settings = (new LegacyPostTypeSettings($this->service([
            'options_external_content_sources'                         => '2',
            'options_external_content_sources_0_post_type'             => 'event',
            'options_external_content_sources_0_rules'                 => '2',
            'options_external_content_sources_0_rules_relation'        => 'AND',
            'options_external_content_sources_0_rules_0_property_path' => '@type',
            'options_external_content_sources_0_rules_0_operator'      => 'EQUALS',
            'options_external_content_sources_0_rules_0_value'         => 'Event',
            'options_external_content_sources_0_rules_1_property_path' => 'name',
            'options_external_content_sources_0_rules_1_operator'      => 'NOT_CONTAINS',
            'options_external_content_sources_0_rules_1_value'         => 'cancelled',
            'options_external_content_sources_1_post_type'             => 'place',
            'options_external_content_sources_1_rules'                 => '1',
            'options_external_content_sources_1_rules_0_property_path' => 'ignored',
            'options_external_content_sources_1_filters'               => [],
        ])))->get();

        $this->assertSame([
            [['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event']],
            [['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'cancelled']],
        ], $settings['event']['filters']);
        $this->assertSame([], $settings['place']['filters'], 'Saved filters win over legacy rules.');
    }

    #[TestDox('option names include every row, the legacy rules and the field key references')]
    public function testGetOptionNames(): void
    {
        $names = (new LegacyPostTypeSettings($this->service([
            'options_post_type_schema_types'           => '1',
            'options_external_content_sources'         => '1',
            'options_external_content_sources_0_rules' => '1',
        ])))->getOptionNames();

        foreach (
            [
                'options_post_type_schema_types',
                'options_post_type_schema_types_0_post_type',
                'options_post_type_schema_types_0_schema_type',
                'options_external_content_sources',
                'options_external_content_sources_0_post_type',
                'options_external_content_sources_0_source_typesense_host',
                'options_external_content_sources_0_filters',
                'options_external_content_sources_0_rules_relation',
                'options_external_content_sources_0_rules_0_property_path',
            ] as $name
        ) {
            $this->assertContains($name, $names);
            $this->assertContains("_{$name}", $names);
        }
        $this->assertSame(array_values(array_unique($names)), $names);
    }

    private function service(array $options): FakeWpService
    {
        return new FakeWpService([
            'getOption'  => fn($name, $default = false) => $options[$name] ?? $default,
            // Like get_options(), missing options are false.
            'getOptions' => fn($names) => array_combine($names, array_map(fn($name) => $options[$name] ?? false, $names)),
        ]);
    }
}
