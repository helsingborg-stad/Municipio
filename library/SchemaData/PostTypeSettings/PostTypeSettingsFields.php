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
     * The key of the General tab.
     */
    public const GENERAL_TAB_KEY = 'field_6940b7a1c3d21';

    /**
     * The settings on the General tab that are not about schema data.
     */
    public const GENERAL_FIELDS = [
        self::SHOW_DATE_PUBLISHED,
        self::SHOW_DATE_UPDATED,
        self::EASY_READING,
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
    ];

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
        $fieldNames = array_keys(self::FIELD_KEYS);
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
