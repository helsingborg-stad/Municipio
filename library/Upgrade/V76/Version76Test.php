<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V76;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use WpService\Contracts\UpdateOption;
use wpdb;

class Version76Test extends TestCase
{
    private const FILTERS = [[['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event']]];

    #[TestDox('schema types and sources move to the settings of their post type, with their field keys')]
    public function testSettingsAreMoved(): void
    {
        $service = $this->service($this->legacySettings());

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame([
            '_mun_post_type_event_schema_type'                => 'field_66da9e4dffa66',
            'mun_post_type_event_schema_type'                 => 'Event',
            '_mun_post_type_event_automatic_import_schedule'  => 'field_66da9961f781e',
            'mun_post_type_event_automatic_import_schedule'   => 'hourly',
            '_mun_post_type_event_source_type'                => 'field_66da92a003554',
            'mun_post_type_event_source_type'                 => 'typesense',
            '_mun_post_type_event_source_typesense_host'      => 'field_66da93a44c9a5',
            'mun_post_type_event_source_typesense_host'       => 'search.example.com',
            '_mun_post_type_event_filters'                    => 'field_6940a1c2e3f60',
            'mun_post_type_event_filters'                     => self::FILTERS,
            '_mun_post_type_place_schema_type'                => 'field_66da9e4dffa66',
            'mun_post_type_place_schema_type'                 => 'Place',
        ], $service->options);
    }

    #[TestDox('a setting already saved on the settings page is kept')]
    public function testSavedSettingIsKept(): void
    {
        $service = $this->service($this->legacySettings() + ['mun_post_type_event_schema_type' => 'ExhibitionEvent']);

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame('ExhibitionEvent', $service->options['mun_post_type_event_schema_type']);
        $this->assertArrayNotHasKey('_mun_post_type_event_schema_type', $service->options);
        $this->assertSame('typesense', $service->options['mun_post_type_event_source_type']);
    }

    #[TestDox('the first row of a post type is moved, and every row is deleted')]
    public function testFirstRowOfPostTypeIsMoved(): void
    {
        $service = $this->service([
            'options_post_type_schema_types'               => '2',
            'options_post_type_schema_types_0_post_type'   => 'event',
            'options_post_type_schema_types_0_schema_type' => 'Event',
            'options_post_type_schema_types_1_post_type'   => 'event',
            'options_post_type_schema_types_1_schema_type' => 'ExhibitionEvent',
        ]);

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame([
            '_mun_post_type_event_schema_type' => 'field_66da9e4dffa66',
            'mun_post_type_event_schema_type'  => 'Event',
        ], $service->options);
    }

    #[TestDox('legacy filter rules are moved as filter groups')]
    public function testLegacyFilterRulesAreMoved(): void
    {
        $service = $this->service([
            'options_external_content_sources'                         => '1',
            'options_external_content_sources_0_post_type'             => 'event',
            'options_external_content_sources_0_source_type'           => 'json',
            'options_external_content_sources_0_rules'                 => '1',
            'options_external_content_sources_0_rules_0_property_path' => '@type',
            'options_external_content_sources_0_rules_0_operator'      => 'EQUALS',
            'options_external_content_sources_0_rules_0_value'         => 'Event',
        ]);

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame(self::FILTERS, $service->options['mun_post_type_event_filters']);
        $this->assertSame([], array_values(array_filter(array_keys($service->options), fn($name) => str_contains($name, 'options_'))));
    }

    #[TestDox('running the migration twice gives the same result')]
    public function testMigrationIsIdempotent(): void
    {
        $service = $this->service($this->legacySettings());

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();
        $afterFirstRun = $service->options;
        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame($afterFirstRun, $service->options);
    }

    #[TestDox('a failed write stops the migration before legacy options are deleted')]
    public function testFailedWriteKeepsLegacyOptions(): void
    {
        $service = $this->service($this->legacySettings(), failWrites: true);

        try {
            (new Version76($service, $this->wpdb($service)))->upgradeToVersion();
            $this->fail('Expected exception');
        } catch (\RuntimeException) {
        }

        $this->assertSame($this->legacySettings(), $service->options);
    }

    #[TestDox('options of sub fields that the repeaters no longer have are deleted too')]
    public function testLeftoverSubFieldOptionsAreDeleted(): void
    {
        $service = $this->service($this->legacySettings() + [
            'options_external_content_sources_0_taxonomies'             => '1',
            '_options_external_content_sources_0_taxonomies'            => 'field_old',
            'options_external_content_sources_0_taxonomies_0_name'      => 'Category',
            'options_post_type_schema_types_9_post_type'                => 'stale',
            'options_unrelated'                                         => 'kept',
        ]);

        (new Version76($service, $this->wpdb($service)))->upgradeToVersion();

        $this->assertSame([], array_values(array_filter(
            array_keys($service->options),
            fn($name) => preg_match('/^_?options_(post_type_schema_types|external_content_sources)/', $name)
        )));
        $this->assertSame('kept', $service->options['options_unrelated']);
    }

    /**
     * A wpdb that finds the options of the service by the prefix of a LIKE query.
     */
    private function wpdb(object $service): wpdb
    {
        $wpdb          = $this->createMock(wpdb::class);
        $wpdb->options = 'wp_options';
        $wpdb->method('esc_like')->willReturnArgument(0);
        $wpdb->method('prepare')->willReturnCallback(fn($query, $like) => $like);
        $wpdb->method('get_col')->willReturnCallback(fn($like) => array_values(array_filter(
            array_keys($service->options),
            fn($name) => str_starts_with($name, substr($like, 0, -1))
        )));

        return $wpdb;
    }

    private function legacySettings(): array
    {
        return [
            'options_post_type_schema_types'                         => '2',
            '_options_post_type_schema_types'                        => 'field_66da9e0affa64',
            'options_post_type_schema_types_0_post_type'             => 'event',
            '_options_post_type_schema_types_0_post_type'            => 'field_66da9e38ffa65',
            'options_post_type_schema_types_0_schema_type'           => 'Event',
            '_options_post_type_schema_types_0_schema_type'          => 'field_66da9e4dffa66',
            'options_post_type_schema_types_1_post_type'             => 'place',
            'options_post_type_schema_types_1_schema_type'           => 'Place',
            'options_external_content_sources'                       => '1',
            '_options_external_content_sources'                      => 'field_66da923803552',
            'options_external_content_sources_0_post_type'           => 'event',
            '_options_external_content_sources_0_post_type'          => 'field_66da926c03553',
            'options_external_content_sources_0_automatic_import_schedule' => 'hourly',
            'options_external_content_sources_0_source_type'         => 'typesense',
            'options_external_content_sources_0_source_typesense_host' => 'search.example.com',
            '_options_external_content_sources_0_source_typesense_host' => 'field_66da93a44c9a5',
            'options_external_content_sources_0_filters'             => self::FILTERS,
        ];
    }

    private function service(array $options, bool $failWrites = false): GetOption&GetOptions&UpdateOption&DeleteOption
    {
        return new class ($options, $failWrites) implements GetOption, GetOptions, UpdateOption, DeleteOption {
            public function __construct(public array $options, private bool $failWrites)
            {
            }

            public function getOption(string $option, mixed $defaultValue = false): mixed
            {
                return $this->options[$option] ?? $defaultValue;
            }

            public function getOptions(array $options): array
            {
                return array_combine($options, array_map(fn($name) => $this->options[$name] ?? false, $options));
            }

            public function updateOption(string $option, mixed $value, bool|null $autoload = null): bool
            {
                if ($this->failWrites) {
                    return false;
                }
                $this->options[$option] = $value;
                return true;
            }

            public function deleteOption(string $option): bool
            {
                $existed = array_key_exists($option, $this->options);
                unset($this->options[$option]);
                return $existed;
            }
        };
    }
}
