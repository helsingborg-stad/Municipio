<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V76;

use Municipio\SchemaData\PostTypeSettings\LegacyPostTypeSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsWriter;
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

        (new PostTypeSettingsWriter($this->wpService))->write($legacySettings->get());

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
}
