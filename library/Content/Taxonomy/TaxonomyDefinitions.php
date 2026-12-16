<?php

declare(strict_types=1);

namespace Municipio\Content\Taxonomy;

use AcfService\Contracts\GetField;
use AcfService\Contracts\UpdateField;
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
    private const EDITABLE = ['slug', 'hierarchical', 'public', 'show_ui'];

    /**
     * Constructor.
     *
     * @param SanitizeTitle&WpSlash $wpService
     * @param GetField&UpdateField $acfService
     */
    public function __construct(private SanitizeTitle&WpSlash $wpService, private GetField&UpdateField $acfService)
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

            $taxonomies[$this->getKey((string) ($row['label'] ?? ''))] = $row;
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
     * Gets the key that a taxonomy with a label is registered with.
     */
    public function getKey(string $label): string
    {
        return $this->wpService->sanitizeTitle($label);
    }

    /**
     * Saves the taxonomies that a post type uses.
     *
     * A taxonomy that is no longer among them is disconnected from the post type. It is deleted if
     * no other post type uses it.
     *
     * @param string $postType The post type.
     * @param array<array<string, mixed>> $rows The details of each taxonomy.
     */
    public function saveConnected(string $postType, array $rows): void
    {
        $taxonomies = $this->getAll();
        $saved      = [];

        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $key   = $this->getKey($label);

            if ($key === '') {
                continue;
            }

            $taxonomy         = $taxonomies[$key] ?? ['label' => $label, 'connected_post_types' => []];
            $taxonomies[$key] = $this->addPostType(
                array_merge($taxonomy, array_intersect_key($row, array_flip(self::EDITABLE))),
                $postType
            );
            $saved[$key]      = true;
        }

        foreach (array_diff_key($this->getConnected($postType), $saved) as $key => $taxonomy) {
            $taxonomy['connected_post_types'] = array_values(array_diff($taxonomy['connected_post_types'], [$postType]));
            $taxonomies[$key]                 = $taxonomy;

            if ($taxonomy['connected_post_types'] === []) {
                unset($taxonomies[$key]);
            }
        }

        $this->save($taxonomies);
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
