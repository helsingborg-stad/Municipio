<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V78;

use Municipio\TestUtils\InMemoryOptions;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use wpdb;

class Version78Test extends TestCase
{
    private const ROWS = 'options_avabile_dynamic_post_types';

    private const SLUGS = [
        self::ROWS                              => '2',
        '_' . self::ROWS                        => 'field_56b347f3ffb6c',
        self::ROWS . '_0_post_type_name'        => 'event',
        '_' . self::ROWS . '_0_post_type_name'  => 'field_56b3619c5defc',
        self::ROWS . '_1_post_type_name'        => 'a-very-long-post-ty',
    ];

    private const LEGACY = [
        self::ROWS . '_0_post_type_name'         => 'Event',
        self::ROWS . '_1_post_type_name'         => 'A very long post type name',
    ] + self::SLUGS + [
        self::ROWS . '_0_slug'                   => 'kalender',
        '_' . self::ROWS . '_0_slug'             => 'field_56b36c01e0619',
        self::ROWS . '_0_place_under_pages_menu' => '1',
        self::ROWS . '_0_show_in_nav_menus'      => '0',
        self::ROWS . '_0_exclude_from_search'    => '1',
        self::ROWS . '_0_api_source_url'         => 'removed earlier',
        self::ROWS . '_1_public'                 => '0',
        self::ROWS . '_7_slug'                   => 'stale',
    ];

    private const MIGRATED = self::SLUGS + [
        '_mun_post_type_event_slug'                   => 'field_56b36c01e0619',
        'mun_post_type_event_slug'                    => 'kalender',
        '_mun_post_type_event_place_under_pages_menu' => 'field_64fef9ff25f70',
        'mun_post_type_event_place_under_pages_menu'  => '0',
        '_mun_post_type_event_display_name'           => 'field_6912b0c4a7e51',
        'mun_post_type_event_display_name'            => 'Event',

        '_mun_post_type_a-very-long-post-ty_public'       => 'field_56b361b25defd',
        'mun_post_type_a-very-long-post-ty_public'        => '0',
        'mun_post_type_a-very-long-post-ty_rest_base'     => 'a-very-long-post-type-name',
        '_mun_post_type_a-very-long-post-ty_display_name' => 'field_6912b0c4a7e51',
        'mun_post_type_a-very-long-post-ty_display_name'  => 'A very long post type name',
    ];

    #[TestDox('the settings of each row move to its post type, with their field keys, and only the slugs remain in the list')]
    public function testSettingsAreMoved(): void
    {
        $this->assertEquals(self::MIGRATED, $this->migrate(new InMemoryOptions(self::LEGACY))->options);
    }

    #[TestDox('running the migration twice gives the same result')]
    public function testMigrationIsIdempotent(): void
    {
        $this->assertEquals(self::MIGRATED, $this->migrate($this->migrate(new InMemoryOptions(self::LEGACY)))->options);
    }

    #[TestDox('a setting already saved on the settings page is kept')]
    public function testSavedSettingIsKept(): void
    {
        $service = $this->migrate(new InMemoryOptions(self::LEGACY + ['mun_post_type_event_slug' => 'saved']));

        $this->assertSame('saved', $service->options['mun_post_type_event_slug']);
    }

    #[TestDox('a failed write stops the migration before legacy options are deleted')]
    public function testFailedWriteKeepsLegacyOptions(): void
    {
        $service = new InMemoryOptions(self::LEGACY, failWrites: true);

        try {
            $this->migrate($service);
            $this->fail('Expected exception');
        } catch (\RuntimeException) {
        }

        $this->assertSame(self::LEGACY, $service->options);
    }

    private function migrate(InMemoryOptions $service): InMemoryOptions
    {
        (new Version78($service, $this->wpdb($service), self::sanitizeTitle(...)))->upgradeToVersion();

        return $service;
    }

    /**
     * A wpdb that finds the options of the service by the prefix of a LIKE query.
     */
    private function wpdb(InMemoryOptions $service): wpdb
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

    private static function sanitizeTitle(string $title): string
    {
        return trim(str_replace(' ', '-', strtolower($title)), '-');
    }
}
