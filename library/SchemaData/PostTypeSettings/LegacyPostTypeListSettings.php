<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use WpService\Contracts\GetOption;

/**
 * Reads the on/off settings that were stored as lists of post types on other settings pages.
 *
 * Before: "Content > Timestamp" had a list of the post types that show their date published
 * and one of those that show their date updated, and "Settings > Easy reading" a list of the
 * post types that have easy reading.
 *
 * Used by the V77 migration, and as a fallback until it has run, since upgrades only
 * run on front end requests while settings are also read in admin, cron and CLI.
 */
class LegacyPostTypeListSettings
{
    /**
     * The field on the settings page that each list becomes, by option name.
     */
    public const LISTS = [
        'options_show_date_published'    => PostTypeSettingsFields::SHOW_DATE_PUBLISHED,
        'options_show_date_updated'      => PostTypeSettingsFields::SHOW_DATE_UPDATED,
        'options_easy_reading_posttypes' => PostTypeSettingsFields::EASY_READING,
    ];

    /**
     * Constructor.
     *
     * @param GetOption $wpService
     */
    public function __construct(private GetOption $wpService)
    {
    }

    /**
     * Gets the settings that the lists turn on, by post type.
     *
     * @return array<string, array<string, string>> Settings by post type, '1' for each one turned on.
     */
    public function get(): array
    {
        $settings = [];

        foreach (self::LISTS as $optionName => $fieldName) {
            $postTypes = $this->wpService->getOption($optionName, []);

            foreach (is_array($postTypes) ? $postTypes : [] as $postType) {
                if (is_string($postType) && $postType !== '') {
                    $settings[$postType][$fieldName] = '1';
                }
            }
        }

        return $settings;
    }

    /**
     * Gets the names of the list options, with their ACF field key references.
     *
     * @return string[] The option names.
     */
    public function getOptionNames(): array
    {
        $names = array_keys(self::LISTS);

        return [...$names, ...array_map(static fn(string $name) => "_{$name}", $names)];
    }
}
