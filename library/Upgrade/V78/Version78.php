<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V78;

use Closure;
use Municipio\SchemaData\PostTypeSettings\LegacyCustomPostTypeSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsWriter;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use WpService\Contracts\UpdateOption;
use wpdb;

/**
 * Moves how the theme's post types are registered to the settings of each post type.
 *
 * Before: each row of the list on "Appearance > Post Types" had a name, that the slug of the post
 * type was made from, and all of its settings.
 * After: the rows only have the slug. The name is the display name, unless there already was one,
 * and the settings are stored as options named mun_post_type_{post type}_{field name}.
 *
 * Also run before the list is saved, if the upgrade has not run by then. The settings are stored
 * by row number, so removing or moving a row would otherwise give post types each other's settings.
 */
class Version78 implements VersionInterface
{
    /**
     * Constructor.
     *
     * @param GetOption&GetOptions&UpdateOption&DeleteOption $wpService
     * @param wpdb $wpdb Finds the options of sub fields that the list no longer has.
     * @param Closure(string): string|null $sanitizeTitle Sanitizer, defaults to sanitize_title().
     */
    public function __construct(
        private GetOption&GetOptions&UpdateOption&DeleteOption $wpService,
        private wpdb $wpdb,
        private ?Closure $sanitizeTitle = null,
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
        $legacySettings = new LegacyCustomPostTypeSettings($this->wpService, $this->sanitizeTitle);

        (new PostTypeSettingsWriter($this->wpService))->write($legacySettings->get());

        // After the names are stored as display names, so they are not lost if this is interrupted.
        foreach ($legacySettings->getSlugs() as $name => $slug) {
            if (!$this->wpService->updateOption($name, $slug) && $this->wpService->getOption($name) !== $slug) {
                throw new \RuntimeException("Could not migrate post type slug {$name}.");
            }
        }

        foreach ($this->getLegacyOptionNames() as $name) {
            $this->wpService->deleteOption($name);
        }
    }

    /**
     * Gets the names of all options of the rows, except the slugs of the post types.
     *
     * @return string[] The option names.
     */
    private function getLegacyOptionNames(): array
    {
        $names = [];

        foreach ([LegacyCustomPostTypeSettings::ROWS . '_', '_' . LegacyCustomPostTypeSettings::ROWS . '_'] as $prefix) {
            $query = $this->wpdb->prepare(
                "SELECT option_name FROM {$this->wpdb->options} WHERE option_name LIKE %s",
                $this->wpdb->esc_like($prefix) . '%'
            );
            $names = [...$names, ...array_map('strval', (array) $this->wpdb->get_col($query))];
        }

        $namePattern = '/^_?' . LegacyCustomPostTypeSettings::ROWS . '_\d+_' . LegacyCustomPostTypeSettings::NAME_FIELD . '$/';

        return array_values(array_filter($names, static fn (string $name): bool => preg_match($namePattern, $name) !== 1));
    }
}
