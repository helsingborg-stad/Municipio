<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Municipio\SchemaData\ExternalContent\Config\LegacyFilterRules;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;

/**
 * Reads the settings stored by the former central settings pages.
 *
 * Before: the schema type of every post type was a row in the options_post_type_schema_types
 * repeater, and every external content source a row in the options_external_content_sources
 * repeater. If a post type has more than one row, its first row is used.
 *
 * Used by the V76 migration, and as a fallback until it has run, since upgrades only
 * run on front end requests while settings are also read in admin, cron and CLI.
 */
class LegacyPostTypeSettings
{
    public const SCHEMA_ROWS = 'options_post_type_schema_types';
    public const SOURCE_ROWS = 'options_external_content_sources';

    /**
     * Constructor.
     *
     * @param GetOption&GetOptions $wpService
     */
    public function __construct(private GetOption&GetOptions $wpService)
    {
    }

    /**
     * Gets the legacy settings by post type.
     *
     * @return array<string, array<string, mixed>> Settings by post type, named as on the settings page.
     */
    public function get(): array
    {
        $settings = [];

        foreach ($this->getRows(self::SCHEMA_ROWS, [PostTypeSettingsFields::SCHEMA_TYPE]) as $postType => $row) {
            $settings[$postType] = $row;
        }

        foreach ($this->getRows(self::SOURCE_ROWS, PostTypeSettingsFields::SOURCE_FIELDS) as $postType => $row) {
            $settings[$postType] = array_merge($settings[$postType] ?? [], $row);
        }

        return $settings;
    }

    /**
     * Gets the names of all legacy options, with their ACF field key references.
     *
     * @return string[] The option names.
     */
    public function getOptionNames(): array
    {
        $names = [];

        foreach ([self::SCHEMA_ROWS => [PostTypeSettingsFields::SCHEMA_TYPE], self::SOURCE_ROWS => PostTypeSettingsFields::SOURCE_FIELDS] as $group => $fieldNames) {
            $names[]   = $group;
            $nbrOfRows = $this->getNumberOfRows($group);

            for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
                $prefix = "{$group}_{$rowIndex}";
                $names  = [...$names, ...array_map(static fn(string $field) => "{$prefix}_{$field}", ['post_type', ...$fieldNames])];

                if ($group === self::SOURCE_ROWS) {
                    $names = [...$names, ...(new LegacyFilterRules($this->wpService))->getOptionNames($prefix)];
                }
            }
        }

        $names = array_values(array_unique($names));

        return [...$names, ...array_map(static fn(string $name) => "_{$name}", $names)];
    }

    /**
     * Gets the rows of a repeater by post type. Only the first row of a post type is used.
     *
     * @param string $group The option name of the repeater.
     * @param string[] $fieldNames The sub fields to read, besides the post type.
     * @return array<string, array<string, mixed>> The rows by post type.
     */
    private function getRows(string $group, array $fieldNames): array
    {
        $nbrOfRows = $this->getNumberOfRows($group);

        if ($nbrOfRows === 0) {
            return [];
        }

        $optionNames = [];
        for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
            foreach (['post_type', ...$fieldNames] as $fieldName) {
                $optionNames[] = "{$group}_{$rowIndex}_{$fieldName}";
            }
        }

        $options = $this->wpService->getOptions($optionNames);
        $rows    = [];

        for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
            $prefix   = "{$group}_{$rowIndex}";
            $postType = $options["{$prefix}_post_type"] ?? null;

            if (!is_string($postType) || $postType === '' || array_key_exists($postType, $rows)) {
                continue;
            }

            $rows[$postType] = $this->getRow($prefix, $fieldNames, $options);
        }

        return $rows;
    }

    /**
     * Gets the stored sub field values of a row.
     *
     * @param string $prefix The option name prefix of the row.
     * @param string[] $fieldNames The sub fields.
     * @param array<string, mixed> $options The fetched options.
     * @return array<string, mixed> The values by field name.
     */
    private function getRow(string $prefix, array $fieldNames, array $options): array
    {
        $row = [];

        foreach ($fieldNames as $fieldName) {
            $value = $options["{$prefix}_{$fieldName}"] ?? false;

            if ($value !== false) {
                $row[$fieldName] = $value;
            }
        }

        // Until the V75 upgrade has run, the filter rules are only stored in the legacy format.
        if (in_array('filters', $fieldNames, strict: true) && !array_key_exists('filters', $row)) {
            $groups = (new LegacyFilterRules($this->wpService))->getFilterGroups($prefix);

            if ($groups !== null) {
                $row['filters'] = $groups;
            }
        }

        return $row;
    }

    /**
     * Gets the number of rows of a repeater.
     */
    private function getNumberOfRows(string $group): int
    {
        return intval($this->wpService->getOption($group, 0));
    }
}
