<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Municipio\TestUtils\InMemoryOptions;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class LegacyCustomPostTypeSettingsTest extends TestCase
{
    #[TestDox('the stored settings of each row are read by post type, without the removed ones')]
    public function testGet(): void
    {
        $this->assertSame(
            [
                'my-event' => ['slug' => 'events', 'public' => '0', 'display_name' => 'My Event'],
                'place'    => ['display_name' => 'Platser', 'supports' => ['author']],
            ],
            $this->settings([
                ['post_type_name' => 'My Event', 'slug' => 'events', 'public' => '0', 'exclude_from_search' => '1'],
                ['post_type_name' => 'Place', 'display_name' => 'Platser', 'supports' => ['author']],
                ['post_type_name' => '', 'slug' => 'nameless'],
            ])->get()
        );
    }

    #[TestDox('a post type that was not available in menus was not placed under pages')]
    public function testPlaceUnderPagesMenu(): void
    {
        $this->assertSame(
            [
                'off'     => ['place_under_pages_menu' => '0', 'display_name' => 'off'],
                'on'      => ['place_under_pages_menu' => '1', 'display_name' => 'on'],
                'default' => ['place_under_pages_menu' => '1', 'display_name' => 'default'],
            ],
            $this->settings([
                ['post_type_name' => 'off', 'place_under_pages_menu' => '1', 'show_in_nav_menus' => '0'],
                ['post_type_name' => 'on', 'place_under_pages_menu' => '1', 'show_in_nav_menus' => '1'],
                ['post_type_name' => 'default', 'place_under_pages_menu' => '1'],
            ])->get()
        );
    }

    #[TestDox('the last of several rows for the same post type is used, like when they were registered')]
    public function testLastRowIsUsed(): void
    {
        $this->assertSame(['event' => ['slug' => 'second', 'display_name' => 'event']], $this->settings([
            ['post_type_name' => 'Event', 'slug' => 'first', 'public' => '0'],
            ['post_type_name' => 'event', 'slug' => 'second'],
        ])->get());
    }

    #[TestDox('the REST base is kept when it was made from a name longer than the slug, and there is no permalink')]
    public function testRestBase(): void
    {
        $settings = $this->settings([
            ['post_type_name' => 'A very long post type name', 'slug' => ''],
            ['post_type_name' => 'Another long post type name', 'slug' => 'another'],
        ])->get();

        $this->assertSame('a-very-long-post-type-name', $settings['a-very-long-post-ty']['rest_base']);
        $this->assertArrayNotHasKey('rest_base', $settings['another-long-post-t']);
    }

    #[TestDox('the settings are migrated from database version 78')]
    public function testIsMigrated(): void
    {
        $this->assertFalse((new LegacyCustomPostTypeSettings(new InMemoryOptions()))->isMigrated());
        $this->assertFalse((new LegacyCustomPostTypeSettings(new InMemoryOptions(['municipio_db_version' => '77'])))->isMigrated());
        $this->assertTrue((new LegacyCustomPostTypeSettings(new InMemoryOptions(['municipio_db_version' => '78'])))->isMigrated());
    }

    private function settings(array $rows): LegacyCustomPostTypeSettings
    {
        $options = ['options_avabile_dynamic_post_types' => (string) count($rows)];

        foreach ($rows as $index => $row) {
            foreach ($row as $name => $value) {
                $options["options_avabile_dynamic_post_types_{$index}_{$name}"] = $value;
            }
        }

        return new LegacyCustomPostTypeSettings(new InMemoryOptions($options), self::sanitizeTitle(...));
    }

    private static function sanitizeTitle(string $title): string
    {
        return trim(str_replace(' ', '-', strtolower($title)), '-');
    }
}
