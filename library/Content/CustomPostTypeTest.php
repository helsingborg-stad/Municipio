<?php

declare(strict_types=1);

namespace Municipio\Content;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CustomPostTypeTest extends TestCase
{
    #[DataProvider('displayNameProvider')]
    public function testGetDisplayName(array $typeDefinition, string $expected): void
    {
        $this->assertSame($expected, CustomPostType::getDisplayName($typeDefinition));
    }

    public static function displayNameProvider(): array
    {
        return [
            'uses display name when set'          => [['post_type_name' => 'Intranet News', 'display_name' => 'Nyheter'], 'Nyheter'],
            'falls back when display name empty'  => [['post_type_name' => 'Intranet News', 'display_name' => ''], 'Intranet News'],
            'falls back when only whitespace'     => [['post_type_name' => 'Intranet News', 'display_name' => '   '], 'Intranet News'],
            'falls back when display name absent' => [['post_type_name' => 'Intranet News'], 'Intranet News'],
            'trims display name'                  => [['post_type_name' => 'Intranet News', 'display_name' => ' Nyheter '], 'Nyheter'],
        ];
    }

    /**
     * The key is derived from the post type name only, so a display name
     * never changes which post type the posts belong to.
     */
    public function testPostTypeKeyIgnoresDisplayName(): void
    {
        $definition = ['post_type_name' => 'Intranet News', 'display_name' => 'Nyheter'];

        $this->assertSame(
            'intranet-news',
            CustomPostType::getPostTypeKey($definition['post_type_name'], self::sanitizeTitle(...))
        );
    }

    /**
     * Keys are truncated before sanitizing, as they always have been.
     * Changing the order would give a different key for multibyte names.
     */
    public function testPostTypeKeyTruncatesBeforeSanitizing(): void
    {
        $name = 'Förskola och utbildning';

        $this->assertSame('forskola-och-utbil', CustomPostType::getPostTypeKey($name, self::sanitizeTitle(...)));
        $this->assertNotSame(
            substr(self::sanitizeTitle($name), 0, 19),
            CustomPostType::getPostTypeKey($name, self::sanitizeTitle(...))
        );
    }

    public function testTypeDefinitionHasDefaultsWithoutSettings(): void
    {
        $this->assertSame([
            'post_type_name'         => 'Event',
            'display_name'           => '',
            'slug'                   => '',
            'rest_base'              => '',
            'with_front'             => true,
            'menu_icon'              => false,
            'menu_position'          => 25,
            'public'                 => true,
            'hierarchical'           => true,
            'place_under_pages_menu' => false,
            'supports'               => [],
        ], CustomPostType::getTypeDefinition('Event', []));
    }

    /**
     * Settings are read from options, so on/off settings are strings.
     */
    public function testTypeDefinitionConvertsStoredSettings(): void
    {
        $this->assertSame([
            'post_type_name'         => 'Event',
            'display_name'           => 'Evenemang',
            'slug'                   => 'kalender',
            'rest_base'              => '',
            'with_front'             => false,
            'menu_icon'              => ['id' => 12],
            'menu_position'          => 5,
            'public'                 => false,
            'hierarchical'           => false,
            'place_under_pages_menu' => true,
            'supports'               => ['thumbnail'],
        ], CustomPostType::getTypeDefinition('Event', [
            'display_name'           => 'Evenemang',
            'slug'                   => 'kalender',
            'with_front'             => '0',
            'menu_icon'              => '12',
            'menu_position'          => '5',
            'public'                 => '0',
            'hierarchical'           => '',
            'place_under_pages_menu' => '1',
            'supports'               => ['thumbnail'],
            'schema_type'            => 'Event',
        ]));
        $this->assertSame([], CustomPostType::getTypeDefinition('Event', ['supports' => ''])['supports']);
    }

    public function testOnlySavedSlugIsLocked(): void
    {
        $customPostType = (new \ReflectionClass(CustomPostType::class))->newInstanceWithoutConstructor();

        $this->assertSame(1, $customPostType->lockSavedSlug(['value' => 'event'])['readonly']);
        $this->assertArrayNotHasKey('readonly', $customPostType->lockSavedSlug(['value' => '']));
        $this->assertFalse($customPostType->lockSavedSlug(false));
    }

    /**
     * sanitize_title() percent-encodes letters that are not Latin, and WordPress registers the
     * post type without the percent signs.
     */
    #[DataProvider('postTypeKeyProvider')]
    public function testPostTypeKeyIsTheRegisteredKeyAndIsStable(string $name, string $expected): void
    {
        $sanitize    = static fn (string $title): string => preg_match('/[^\x00-\x7F]/', $title) === 1
            ? strtolower(rawurlencode($title))
            : self::sanitizeTitle($title);
        $hasSettings = static fn (string $key): bool => $key === $expected;

        $key = CustomPostType::getPostTypeKey($name, $sanitize, static fn (): bool => false);

        $this->assertSame($expected, $key);
        $this->assertSame($expected, CustomPostType::getPostTypeKey($key, $sanitize, $hasSettings));
    }

    public static function postTypeKeyProvider(): array
    {
        return [
            'shorter than the limit'            => ['新闻稿', 'e696b0e997bbe7a8bf'],
            'as long as WordPress allows'       => ['афиша', 'd0b0d184d0b8d188d0b0'],
            'too long to have been registered'  => ['Новости города', substr(str_replace('%', '', strtolower(rawurlencode('Новости'))), 0, 19)],
            'latin'                             => ['Intranet News', 'intranet-news'],
            'latin name with 20 characters'     => ['abcdefghijklmnopqrst', 'abcdefghijklmnopqrs'],
        ];
    }

    /**
     * Simplified sanitize_title() for tests: transliterates Swedish characters,
     * lowercases and replaces everything else with dashes.
     */
    private static function sanitizeTitle(string $title): string
    {
        $title = strtr($title, ['å' => 'a', 'ä' => 'a', 'ö' => 'o', 'Å' => 'a', 'Ä' => 'a', 'Ö' => 'o']);
        $title = strtolower($title);
        $title = preg_replace('/[^a-z0-9]+/', '-', $title);

        return trim((string) $title, '-');
    }
}
