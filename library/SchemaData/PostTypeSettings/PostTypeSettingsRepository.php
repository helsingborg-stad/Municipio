<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use wpdb;

/**
 * Reads the post type settings from their options.
 *
 * Settings of the former central settings pages are used until the V76 upgrade has moved
 * them. A setting saved on a post type's settings page wins over the legacy one.
 */
class PostTypeSettingsRepository extends AbstractPostTypeSettingsRepository
{
    private ?array $settings = null;

    /**
     * Constructor.
     *
     * @param wpdb $wpdb Finds the stored settings, also before post types are registered.
     * @param GetOption&GetOptions $wpService
     */
    public function __construct(private wpdb $wpdb, private GetOption&GetOptions $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        $settings = (new LegacyPostTypeSettings($this->wpService))->get();

        foreach ($this->getStoredSettings() as $postType => $fields) {
            $settings[$postType] = array_merge($settings[$postType] ?? [], $fields);
        }

        return $this->settings = $settings;
    }

    /**
     * Gets the settings saved on the post types' settings pages.
     *
     * @return array<string, array<string, mixed>> Settings by post type.
     */
    private function getStoredSettings(): array
    {
        $fieldsByOptionName = [];

        foreach ($this->getStoredOptionNames() as $optionName) {
            $postTypeAndField = PostTypeSettingsFields::tryParseOptionName($optionName);

            if ($postTypeAndField !== null) {
                $fieldsByOptionName[$optionName] = $postTypeAndField;
            }
        }

        if ($fieldsByOptionName === []) {
            return [];
        }

        $values   = $this->wpService->getOptions(array_keys($fieldsByOptionName));
        $settings = [];

        foreach ($fieldsByOptionName as $optionName => [$postType, $fieldName]) {
            // Like get_option(), get_options() gives false for a missing option.
            if (($values[$optionName] ?? false) !== false) {
                $settings[$postType][$fieldName] = $values[$optionName];
            }
        }

        return $settings;
    }

    /**
     * Gets the names of all options that start like a post type setting.
     *
     * @return string[] The option names.
     */
    private function getStoredOptionNames(): array
    {
        $query = $this->wpdb->prepare(
            "SELECT option_name FROM {$this->wpdb->options} WHERE option_name LIKE %s",
            $this->wpdb->esc_like(PostTypeSettingsFields::OPTIONS_POST_ID_PREFIX) . '%'
        );

        return array_map('strval', (array) $this->wpdb->get_col($query));
    }
}
