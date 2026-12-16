<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use wpdb;

class PostTypeSettingsRepositoryTest extends TestCase
{
    #[TestDox('settings are read from the options of every post type')]
    public function testReadsStoredSettings(): void
    {
        $repository = $this->repository([
            'mun_post_type_event_schema_type'     => 'Event',
            'mun_post_type_event_source_type'     => 'json',
            'mun_post_type_my_place_schema_type'  => 'Place',
            'mun_post_type_page_schema_type'      => '',
            'mun_post_type_event_unknown_setting' => 'ignored',
        ]);

        $this->assertSame([
            'event'    => ['schema_type' => 'Event', 'source_type' => 'json'],
            'my_place' => ['schema_type' => 'Place'],
            'page'     => ['schema_type' => ''],
        ], $repository->getAll());
        $this->assertSame(['event' => 'Event', 'my_place' => 'Place'], $repository->getSchemaTypes());
        $this->assertSame(['schema_type' => 'Place'], $repository->get('my_place'));
        $this->assertSame([], $repository->get('missing'));
    }

    #[TestDox('the options are found with one query and read with one call')]
    public function testOptionsAreFoundWithOneQuery(): void
    {
        $wpdb          = $this->createMock(wpdb::class);
        $wpdb->options = 'wp_options';
        $wpService     = $this->service(['mun_post_type_event_schema_type' => 'Event']);
        $wpdb->expects($this->once())->method('esc_like')->with('mun_post_type_')->willReturn('mun\\_post\\_type\\_');
        $wpdb->expects($this->once())
            ->method('prepare')
            ->with('SELECT option_name FROM wp_options WHERE option_name LIKE %s', 'mun\\_post\\_type\\_%')
            ->willReturn('query');
        $wpdb->expects($this->once())->method('get_col')->with('query')->willReturn(['mun_post_type_event_schema_type']);
        $repository = new PostTypeSettingsRepository($wpdb, $wpService);

        $repository->getAll();
        $repository->getSchemaTypes();

        $this->assertSame([[['mun_post_type_event_schema_type']]], $wpService->methodCalls['getOptions']);
    }

    #[TestDox('legacy settings are used for what has not been saved on the settings pages')]
    public function testLegacySettingsAreUsedUntilSaved(): void
    {
        $repository = $this->repository([
            'mun_post_type_event_schema_type'              => 'ExhibitionEvent',
            'options_post_type_schema_types'               => '2',
            'options_post_type_schema_types_0_post_type'   => 'event',
            'options_post_type_schema_types_0_schema_type' => 'Event',
            'options_post_type_schema_types_1_post_type'   => 'place',
            'options_post_type_schema_types_1_schema_type' => 'Place',
            'options_external_content_sources'             => '1',
            'options_external_content_sources_0_post_type' => 'event',
            'options_external_content_sources_0_source_type' => 'json',
            'options_external_content_sources_0_filters'   => [],
        ]);

        $this->assertSame(['event' => 'ExhibitionEvent', 'place' => 'Place'], $repository->getSchemaTypes());
        $this->assertSame('json', $repository->get('event')['source_type']);
    }

    #[TestDox('legacy post type lists are used for what has not been saved on the settings pages')]
    public function testLegacyListsAreUsedUntilSaved(): void
    {
        $repository = $this->repository([
            'mun_post_type_page_easy_reading' => '0',
            'options_show_date_updated'       => ['post'],
            'options_easy_reading_posttypes'  => ['page', 'post'],
        ]);

        $this->assertTrue($repository->isEnabled('post', 'show_date_updated'));
        $this->assertTrue($repository->isEnabled('post', 'easy_reading'));
        $this->assertFalse($repository->isEnabled('page', 'easy_reading'));
        $this->assertFalse($repository->isEnabled('page', 'show_date_updated'));
    }

    #[TestDox('the settings in the list of post types are used until the V78 upgrade has run')]
    public function testCustomPostTypeFallback(): void
    {
        $options = [
            'options_avabile_dynamic_post_types'                  => '1',
            'options_avabile_dynamic_post_types_0_post_type_name' => 'event',
            'options_avabile_dynamic_post_types_0_slug'           => 'events',
            'options_avabile_dynamic_post_types_0_public'         => '1',
            'mun_post_type_event_public'                          => '0',
        ];

        $this->assertSame(['slug' => 'events', 'public' => '0', 'display_name' => 'event'], $this->repository($options + ['municipio_db_version' => '77'])->get('event'));
        $this->assertSame(['public' => '0'], $this->repository($options + ['municipio_db_version' => '78'])->get('event'));
    }

    #[TestDox('settings are read again after a switch to another site')]
    public function testSettingsAreReadPerSite(): void
    {
        $wpdb          = $this->createMock(wpdb::class);
        $wpdb->options = 'wp_options';
        $wpdb->method('esc_like')->willReturnArgument(0);
        $wpdb->method('prepare')->willReturn('query');
        $wpdb->method('get_col')->willReturnCallback(fn() => $wpdb->options === 'wp_options'
            ? ['mun_post_type_event_schema_type']
            : ['mun_post_type_place_schema_type']);
        $repository = new PostTypeSettingsRepository($wpdb, $this->service([
            'mun_post_type_event_schema_type' => 'Event',
            'mun_post_type_place_schema_type' => 'Place',
        ]));

        $this->assertSame(['event' => 'Event'], $repository->getSchemaTypes());
        $wpdb->options = 'wp_2_options';
        $this->assertSame(['place' => 'Place'], $repository->getSchemaTypes());
    }

    #[TestDox('sources are returned for post types with a schema type and a source type')]
    public function testSourceSettings(): void
    {
        $repository = new FakePostTypeSettingsRepository([
            'event'   => ['schema_type' => 'Event', 'source_type' => 'json', 'source_json_file_path' => '/a.json', 'filters' => []],
            'place'   => ['schema_type' => 'Place', 'source_type' => ''],
            'orphan'  => ['schema_type' => '', 'source_type' => 'json'],
            'article' => ['schema_type' => 'Article'],
        ]);

        $this->assertSame([
            ['post_type' => 'event', 'source_type' => 'json', 'source_json_file_path' => '/a.json', 'filters' => []],
        ], $repository->getSourceSettings());
    }

    private function repository(array $options): PostTypeSettingsRepository
    {
        $names = array_values(array_filter(array_keys($options), fn($name) => str_starts_with($name, 'mun_post_type_')));

        return new PostTypeSettingsRepository($this->wpdb($names), $this->service($options), static fn (string $title): string => $title);
    }

    private function wpdb(array $optionNames): wpdb&MockObject
    {
        $wpdb          = $this->createMock(wpdb::class);
        $wpdb->options = 'wp_options';
        $wpdb->method('esc_like')->willReturnArgument(0);
        $wpdb->method('prepare')->willReturn('query');
        $wpdb->method('get_col')->willReturn($optionNames);

        return $wpdb;
    }

    private function service(array $options): FakeWpService
    {
        return new FakeWpService([
            'getOption'  => fn($name, $default = false) => $options[$name] ?? $default,
            'getOptions' => fn($names) => array_combine($names, array_map(fn($name) => $options[$name] ?? false, $names)),
        ]);
    }
}
