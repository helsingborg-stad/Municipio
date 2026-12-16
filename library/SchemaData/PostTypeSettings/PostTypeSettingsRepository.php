<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Closure;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use wpdb;

/**
 * Reads the post type settings from their options.
 *
 * Settings of the former central settings pages are used until the V76, V77 and V78
 * upgrades have moved them. A setting saved on a post type's settings page wins over the legacy one.
 */
class PostTypeSettingsRepository extends AbstractPostTypeSettingsRepository
{
    /**
     * Settings by options table, so a switch to another site in a multisite is followed.
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $settings = [];

    /**
     * Constructor.
     *
     * @param wpdb $wpdb Finds the stored settings, also before post types are registered.
     * @param GetOption&GetOptions $wpService
     * @param Closure(string): string|null $sanitizeTitle Sanitizer, defaults to sanitize_title().
     */
    public function __construct(
        private wpdb $wpdb,
        private GetOption&GetOptions $wpService,
        private ?Closure $sanitizeTitle = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        $table = (string) $this->wpdb->options;

        if (array_key_exists($table, $this->settings)) {
            return $this->settings[$table];
        }

        $settings               = [];
        $customPostTypeSettings = new LegacyCustomPostTypeSettings($this->wpService, $this->sanitizeTitle);
        $sources                = [
            // The list of post types remains after the upgrade, so its rows are only read until then.
            $customPostTypeSettings->isMigrated() ? [] : $customPostTypeSettings->get(),
            (new LegacyPostTypeSettings($this->wpService))->get(),
            (new LegacyPostTypeListSettings($this->wpService))->get(),
            $this->getStoredSettings(),
        ];

        foreach ($sources as $source) {
            foreach ($source as $postType => $fields) {
                $settings[$postType] = array_merge($settings[$postType] ?? [], $fields);
            }
        }

        return $this->settings[$table] = $settings;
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
