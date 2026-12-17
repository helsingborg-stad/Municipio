<?php

declare(strict_types=1);

namespace Municipio\Content\Taxonomy;

use AcfService\Contracts\GetField;
use AcfService\Contracts\UpdateField;
use WpService\Contracts\SanitizeTextField;
use WpService\Contracts\SanitizeTitle;
use WpService\Contracts\WpSlash;

/**
 * The taxonomies of the theme. They are stored in one list for all post types, since a taxonomy
 * can be used by several, and edited on the settings page of each post type that uses them.
 */
class TaxonomyDefinitions
{
    private const LIST_FIELD_NAME = 'avabile_dynamic_taxonomies';
    private const LIST_FIELD_KEY  = 'field_56c5e243a1c79';

    /**
     * The details that can be changed after a taxonomy has been added.
     */
    private const EDITABLE = ['label', 'slug', 'hierarchical', 'public', 'show_ui'];

    /**
     * The key a taxonomy is registered with. It is missing for taxonomies that were added when
     * their key was made from their label, and have not been saved since.
     */
    public const SLUG = 'taxonomy_slug';

    /**
     * Constructor.
     *
     * @param SanitizeTitle&SanitizeTextField&WpSlash $wpService
     * @param GetField&UpdateField $acfService
     */
    public function __construct(private SanitizeTitle&SanitizeTextField&WpSlash $wpService, private GetField&UpdateField $acfService)
    {
    }

    /**
     * Gets every taxonomy. If two have the same key the last one is used, as when they are registered.
     *
     * @return array<string, array<string, mixed>> The taxonomies by key.
     */
    public function getAll(): array
    {
        $rows       = $this->acfService->getField(self::LIST_FIELD_NAME, 'option');
        $taxonomies = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $postTypes                   = $row['connected_post_types'] ?? [];
            $row['connected_post_types'] = is_array($postTypes) ? array_values($postTypes) : [];
            $row[self::SLUG]             = $this->getKey((string) (($row[self::SLUG] ?? '') ?: ($row['label'] ?? '')));

            $taxonomies[$row[self::SLUG]] = $row;
        }

        unset($taxonomies['']);

        return $taxonomies;
    }

    /**
     * Gets the taxonomies that a post type uses.
     *
     * @return array<string, array<string, mixed>> The taxonomies by key.
     */
    public function getConnected(string $postType): array
    {
        return array_filter($this->getAll(), static fn (array $taxonomy): bool => in_array($postType, $taxonomy['connected_post_types'], strict: true));
    }

    /**
     * Gets the taxonomies that a post type does not use.
     *
     * @return array<string, array<string, mixed>> The taxonomies by key.
     */
    public function getUnconnected(string $postType): array
    {
        return array_diff_key($this->getAll(), $this->getConnected($postType));
    }

    /**
     * Makes the key of a taxonomy from a slug or label. Applying it to a key returns the same key.
     */
    public function getKey(string $slugOrLabel): string
    {
        return $this->wpService->sanitizeTitle($slugOrLabel);
    }

    /**
     * Gets the name of a taxonomy that is shown to visitors and editors.
     *
     * @param array<string, mixed> $taxonomy The taxonomy.
     */
    public static function getDisplayName(array $taxonomy): string
    {
        $label = trim((string) ($taxonomy['label'] ?? ''));

        return $label !== '' ? $label : (string) ($taxonomy[self::SLUG] ?? '');
    }

    /**
     * Saves the taxonomies that a post type uses.
     *
     * Only what was changed since the rows were loaded is saved. A taxonomy can be changed on the
     * page of another post type in the meantime, and that should not be undone by a page that was
     * opened before.
     *
     * A taxonomy that was removed is disconnected from the post type. It is deleted if no other
     * post type uses it.
     *
     * @param string $postType The post type.
     * @param array<array<string, mixed>> $rows The details of each taxonomy.
     * @param array<array<string, mixed>>|null $loadedRows The rows as they were loaded, or null to save every detail.
     */
    public function saveConnected(string $postType, array $rows, ?array $loadedRows = null): void
    {
        $taxonomies = $this->getAll();
        $connected  = $this->getConnected($postType);
        $rows       = $this->getByKey($rows);
        $loaded     = $loadedRows === null ? null : $this->getByKey($loadedRows);

        foreach ($rows as $key => $row) {
            if (isset($loaded[$key]) && !isset($connected[$key])) {
                // Removed from the post type since the rows were loaded.
                continue;
            }

            $taxonomy         = $taxonomies[$key] ?? [self::SLUG => (string) $key, 'connected_post_types' => []];
            $taxonomies[$key] = $this->addPostType(
                array_merge($taxonomy, $this->getChanges($row, $loaded[$key] ?? [])),
                $postType
            );
        }

        $removed = array_diff_key($loaded === null ? $connected : array_intersect_key($connected, $loaded), $rows);

        foreach ($removed as $key => $taxonomy) {
            $taxonomy['connected_post_types'] = array_values(array_diff($taxonomy['connected_post_types'], [$postType]));
            $taxonomies[$key]                 = $taxonomy;

            if ($taxonomy['connected_post_types'] === []) {
                unset($taxonomies[$key]);
            }
        }

        $this->save($taxonomies);
    }

    /**
     * Gets rows by the key of their taxonomy. Rows without one are left out.
     *
     * @param array<array<string, mixed>> $rows The rows.
     * @return array<string, array<string, mixed>>
     */
    public function getByKey(array $rows): array
    {
        $byKey = [];

        foreach ($rows as $row) {
            $byKey[$this->getKey((string) ($row[self::SLUG] ?? ''))] = $row;
        }

        unset($byKey['']);

        return $byKey;
    }

    /**
     * Gets the details of a row that differ from when it was loaded.
     *
     * @param array<string, mixed> $row The row.
     * @param array<string, mixed> $loadedRow The row as it was loaded, or an empty array for a new one.
     * @return array<string, mixed>
     */
    private function getChanges(array $row, array $loadedRow): array
    {
        $changes = array_filter(
            array_intersect_key($row, array_flip(self::EDITABLE)),
            // On/off details are loaded as booleans, but submitted as 0 or 1.
            static fn (mixed $value, string $name): bool => !array_key_exists($name, $loadedRow)
                || self::toSubmittedValue($value) !== self::toSubmittedValue($loadedRow[$name]),
            ARRAY_FILTER_USE_BOTH
        );

        if (isset($changes['label'])) {
            $changes['label'] = $this->wpService->sanitizeTextField((string) $changes['label']);
        }

        return $changes;
    }

    /**
     * Gets a value the way a form submits it.
     */
    private static function toSubmittedValue(mixed $value): string
    {
        return is_bool($value) ? (string) (int) $value : (is_scalar($value) ? (string) $value : '');
    }

    /**
     * Connects existing taxonomies to a post type.
     *
     * @param string $postType The post type.
     * @param string[] $keys The keys of the taxonomies.
     */
    public function connect(string $postType, array $keys): void
    {
        $taxonomies = $this->getAll();
        $toConnect  = array_intersect_key($taxonomies, array_flip($keys));

        if ($toConnect === []) {
            return;
        }

        $this->save(array_replace(
            $taxonomies,
            array_map(fn (array $taxonomy): array => $this->addPostType($taxonomy, $postType), $toConnect)
        ));
    }

    /**
     * Adds a post type to the ones that use a taxonomy.
     *
     * @param array<string, mixed> $taxonomy The taxonomy.
     * @return array<string, mixed> The taxonomy.
     */
    private function addPostType(array $taxonomy, string $postType): array
    {
        $taxonomy['connected_post_types'] = array_values(array_unique([...$taxonomy['connected_post_types'], $postType]));

        return $taxonomy;
    }

    /**
     * Stores the list of taxonomies.
     *
     * @param array<string, array<string, mixed>> $taxonomies The taxonomies by key.
     */
    private function save(array $taxonomies): void
    {
        // ACF removes slashes from the values it stores.
        $this->acfService->updateField(self::LIST_FIELD_KEY, $this->wpService->wpSlash(array_values($taxonomies)), 'option');
    }
}
