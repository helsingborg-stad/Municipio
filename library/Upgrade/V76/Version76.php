<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V76;

use Municipio\SchemaData\PostTypeSettings\LegacyPostTypeSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use WpService\Contracts\UpdateOption;
use wpdb;

/**
 * Moves the schema types and external content sources to the settings of each post type.
 *
 * Before: the settings pages "Post type schema settings" and "External Content" each had
 * a repeater with a row per post type.
 * After: each post type has its own settings page, and its settings are stored as
 * options named mun_post_type_{post type}_{field name}. If a post type has more than
 * one row, its first row is moved.
 */
class Version76 implements VersionInterface
{
    /**
     * Constructor.
     *
     * @param GetOption&GetOptions&UpdateOption&DeleteOption $wpService
     * @param wpdb $wpdb Finds the options of sub fields that the repeaters no longer have.
     */
    public function __construct(
        private GetOption&GetOptions&UpdateOption&DeleteOption $wpService,
        private wpdb $wpdb,
    ) {
    }

    /**
     * @inheritDoc
     *
     * Every setting is written before any legacy option is deleted, and a setting that
     * is already stored is kept, which makes the migration safe to run again after a failure.
     */
    public function upgradeToVersion(): void
    {
        $legacySettings = new LegacyPostTypeSettings($this->wpService);

        foreach ($legacySettings->get() as $postType => $fields) {
            foreach ($fields as $fieldName => $value) {
                $this->migrateField((string) $postType, $fieldName, $value);
            }
        }

        foreach ([...$legacySettings->getOptionNames(), ...$this->getLeftoverOptionNames()] as $name) {
            $this->wpService->deleteOption($name);
        }
    }

    /**
     * Gets the names of all other options of the repeater rows, e.g. of sub fields that were
     * removed from the repeaters in earlier versions.
     *
     * @return string[] The option names.
     */
    private function getLeftoverOptionNames(): array
    {
        $names = [];

        foreach ([LegacyPostTypeSettings::SCHEMA_ROWS, LegacyPostTypeSettings::SOURCE_ROWS] as $group) {
            foreach (["{$group}_", "_{$group}_"] as $prefix) {
                $query = $this->wpdb->prepare(
                    "SELECT option_name FROM {$this->wpdb->options} WHERE option_name LIKE %s",
                    $this->wpdb->esc_like($prefix) . '%'
                );
                $names = [...$names, ...array_map('strval', (array) $this->wpdb->get_col($query))];
            }
        }

        return $names;
    }

    /**
     * Writes a setting and its field key reference, unless the setting is already stored.
     *
     * @param string $postType The post type.
     * @param string $fieldName The field name.
     * @param mixed $value The value.
     */
    private function migrateField(string $postType, string $fieldName, mixed $value): void
    {
        $fieldKey = PostTypeSettingsFields::FIELD_KEYS[$fieldName] ?? null;
        $name     = PostTypeSettingsFields::getOptionName($postType, $fieldName);

        if ($fieldKey === null || $this->wpService->getOption($name, null) !== null) {
            return;
        }

        $this->writeOption("_{$name}", $fieldKey);
        $this->writeOption($name, $value);
    }

    /**
     * Writes an option, the same way ACF does (not autoloaded).
     *
     * @param string $name The option name.
     * @param mixed $value The value.
     * @throws \RuntimeException If the option could not be written.
     */
    private function writeOption(string $name, mixed $value): void
    {
        // updateOption() also returns false when the stored value is unchanged.
        if (
            !$this->wpService->updateOption($name, $value, false)
            && $this->wpService->getOption($name, null) != $value
        ) {
            throw new \RuntimeException("Could not migrate post type setting {$name}.");
        }
    }
}
