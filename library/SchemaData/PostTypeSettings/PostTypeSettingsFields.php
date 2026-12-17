<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

/**
 * Names and keys of the settings that each post type has on its own settings page.
 *
 * The settings of a post type are stored as options named
 * mun_post_type_{post type}_{field name}, e.g. mun_post_type_event_schema_type.
 */
final class PostTypeSettingsFields
{
    public const OPTIONS_POST_ID_PREFIX = 'mun_post_type_';
    public const MENU_SLUG_PREFIX       = 'mun-post-type-settings-';
    public const FIELD_GROUP_KEY        = 'group_6940b7a1c3d20';

    /**
     * The options page location value of the field group. It matches the settings page of every post type.
     */
    public const LOCATION_VALUE = 'mun-post-type-settings';

    public const SCHEMA_TYPE         = 'schema_type';
    public const SOURCE_TYPE         = 'source_type';
    public const SHOW_DATE_PUBLISHED = 'show_date_published';
    public const SHOW_DATE_UPDATED   = 'show_date_updated';
    public const EASY_READING        = 'easy_reading';

    /**
     * The key of the Content tab.
     */
    public const CONTENT_TAB_KEY = 'field_6940b7a1c3d21';

    /**
     * The settings on the Content tab that are not about schema data.
     */
    public const CONTENT_FIELDS = [
        self::SHOW_DATE_PUBLISHED,
        self::SHOW_DATE_UPDATED,
        self::EASY_READING,
    ];

    /**
     * The key of the Post type tab.
     */
    public const POST_TYPE_TAB_KEY = 'field_6942c1d7e8a31';

    public const AGE_NOTIFICATION      = 'display_age_notification_on_posts';
    public const AGE_NOTIFICATION_DAYS = 'post_age_days';

    /**
     * The settings on the Post type tab, that decide how a post type is registered.
     */
    public const REGISTRATION_FIELDS = [
        'display_name',
        'slug',
        'with_front',
        'menu_icon',
        'menu_position',
        'public',
        'hierarchical',
        'place_under_pages_menu',
        'supports',
    ];

    /**
     * The settings that only post types registered on the post types page of the theme have.
     */
    public const THEME_POST_TYPE_FIELDS = [
        ...self::REGISTRATION_FIELDS,
        self::AGE_NOTIFICATION,
        self::AGE_NOTIFICATION_DAYS,
    ];

    /**
     * The key of the Taxonomies tab.
     */
    public const TAXONOMIES_TAB_KEY = 'field_6942d3f1a4c40';

    public const TAXONOMIES         = 'taxonomies';
    public const CONNECT_TAXONOMIES = 'connect_taxonomies';

    /**
     * ACF field keys of the Taxonomies tab, by field name. They are not settings of the post type,
     * but change the list of taxonomies that all post types share.
     */
    public const TAXONOMY_FIELDS = [
        self::TAXONOMIES         => 'field_6942d3f1a4c41',
        self::CONNECT_TAXONOMIES => 'field_6942d3f1a4c48',
    ];

    /**
     * The settings of the import source, without the post type.
     */
    public const SOURCE_FIELDS = [
        'automatic_import_schedule',
        'source_type',
        'source_json_file_path',
        'source_typesense_api_key',
        'source_typesense_protocol',
        'source_typesense_host',
        'source_typesense_port',
        'source_typesense_collection',
        'filters',
    ];

    /**
     * ACF field keys by field name.
     */
    public const FIELD_KEYS = [
        'schema_type'                 => 'field_66da9e4dffa66',
        'automatic_import_schedule'   => 'field_66da9961f781e',
        'source_type'                 => 'field_66da92a003554',
        'source_json_file_path'       => 'field_66da92db03555',
        'source_typesense_api_key'    => 'field_66da933b4c9a3',
        'source_typesense_protocol'   => 'field_66da93814c9a4',
        'source_typesense_host'       => 'field_66da93a44c9a5',
        'source_typesense_port'       => 'field_66da93cc4c9a6',
        'source_typesense_collection' => 'field_66da93e44c9a7',
        'filters'                     => 'field_6940a1c2e3f60',
        'show_date_published'         => 'field_6941d2e4a7b10',
        'show_date_updated'           => 'field_6941d2e4a7b11',
        'easy_reading'                => 'field_6941d2e4a7b12',
        'display_name'                => 'field_6912b0c4a7e51',
        'slug'                        => 'field_56b36c01e0619',
        'with_front'                  => 'field_57fb6fde23852',
        'menu_icon'                   => 'field_56c1c7c731a5c',
        'menu_position'               => 'field_56b363105df00',
        'public'                      => 'field_56b361b25defd',
        'hierarchical'                => 'field_56b364336050a',
        'place_under_pages_menu'      => 'field_64fef9ff25f70',
        'supports'                    => 'field_56b364a391788',

        'display_age_notification_on_posts' => 'field_633d67ea3f62c',
        'post_age_days'                     => 'field_633d68aec93bb',
    ];

    /**
     * The REST base of a post type without a permalink, if it was made from a name longer than its
     * slug. Stored by the V78 upgrade to keep the REST address, and not shown on the settings page.
     */
    public const REST_BASE = 'rest_base';

    /**
     * Gets the ACF post id that the settings of a post type are saved under.
     */
    public static function getOptionsPostId(string $postType): string
    {
        return self::OPTIONS_POST_ID_PREFIX . $postType;
    }

    /**
     * Gets the menu slug of the settings page of a post type.
     */
    public static function getMenuSlug(string $postType): string
    {
        return self::MENU_SLUG_PREFIX . $postType;
    }

    /**
     * Gets the name of the option that stores a setting of a post type.
     */
    public static function getOptionName(string $postType, string $fieldName): string
    {
        return self::getOptionsPostId($postType) . '_' . $fieldName;
    }

    /**
     * Gets the post type from an ACF post id of a settings page.
     *
     * @return string|null The post type, or null if the post id is not one of a settings page.
     */
    public static function tryGetPostTypeFromOptionsPostId(mixed $postId): ?string
    {
        if (!is_string($postId) || !str_starts_with($postId, self::OPTIONS_POST_ID_PREFIX)) {
            return null;
        }

        $postType = substr($postId, strlen(self::OPTIONS_POST_ID_PREFIX));

        return $postType === '' ? null : $postType;
    }

    /**
     * Splits the name of a settings option into its post type and field name.
     *
     * @return array{0: string, 1: string}|null The post type and the field name, or null if the name is not one of a setting.
     */
    public static function tryParseOptionName(string $optionName): ?array
    {
        $postTypeAndField = self::tryGetPostTypeFromOptionsPostId($optionName);

        if ($postTypeAndField === null) {
            return null;
        }

        // Longest first, so a field name that ends with another one is matched whole.
        $fieldNames = [...array_keys(self::FIELD_KEYS), self::REST_BASE];
        usort($fieldNames, static fn(string $a, string $b) => strlen($b) <=> strlen($a));

        foreach ($fieldNames as $fieldName) {
            $suffix = '_' . $fieldName;

            if (str_ends_with($postTypeAndField, $suffix) && strlen($postTypeAndField) > strlen($suffix)) {
                return [substr($postTypeAndField, 0, -strlen($suffix)), $fieldName];
            }
        }

        return null;
    }
}
