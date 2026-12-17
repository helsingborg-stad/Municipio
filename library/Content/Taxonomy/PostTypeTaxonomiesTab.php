<?php

declare(strict_types=1);

namespace Municipio\Content\Taxonomy;

use Municipio\HooksRegistrar\Hookable;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\EscAttr;
use WpService\Contracts\EscHtml;
use WpService\Contracts\GetPostTypeObject;
use WpService\Contracts\TaxonomyExists;
use WpService\Contracts\WpUnslash;

/**
 * The Taxonomies tab on the settings page of each post type.
 *
 * Its fields are not stored themselves. They show and change the list of taxonomies that all post
 * types share, so a taxonomy used by several post types has the same details on all their pages.
 */
class PostTypeTaxonomiesTab implements Hookable
{
    public const SLUG_FIELD_KEY    = 'field_6942d3f1a4c4a';
    public const USED_BY_FIELD_KEY = 'field_6942d3f1a4c47';

    /**
     * The fields of a row, by the name of the detail in the list of taxonomies.
     */
    public const ROW_FIELDS = [
        'taxonomy_slug' => self::SLUG_FIELD_KEY,
        'label'         => 'field_6942d3f1a4c42',
        'slug'          => 'field_6942d3f1a4c43',
        'hierarchical'  => 'field_6942d3f1a4c44',
        'public'        => 'field_6942d3f1a4c45',
        'show_ui'       => 'field_6942d3f1a4c46',
    ];

    /**
     * The name of the input with the rows as they were loaded.
     */
    public const LOADED_ROWS_INPUT = 'mun_loaded_taxonomies';

    /**
     * The longest key WordPress can register a taxonomy with.
     */
    private const KEY_MAX_LENGTH = 32;

    /**
     * Constructor.
     *
     * @param TaxonomyDefinitions $taxonomies
     * @param AddAction&AddFilter&EscAttr&GetPostTypeObject&TaxonomyExists&WpUnslash&EscHtml&__ $wpService
     */
    public function __construct(
        private TaxonomyDefinitions $taxonomies,
        private AddAction&AddFilter&EscAttr&GetPostTypeObject&TaxonomyExists&WpUnslash&EscHtml&__ $wpService,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $listKey = PostTypeSettingsFields::TAXONOMY_FIELDS[PostTypeSettingsFields::TAXONOMIES];

        $this->wpService->addFilter("acf/load_value/key={$listKey}", [$this, 'loadRows'], 10, 2);
        $this->wpService->addAction("acf/render_field/key={$listKey}", [$this, 'renderLoadedRows']);
        $this->wpService->addFilter("acf/validate_value/key={$listKey}", [$this, 'validateRows'], 10, 2);
        $this->wpService->addFilter('acf/pre_update_value', [$this, 'save'], 10, 4);
        $this->wpService->addFilter('acf/pre_render_fields', [$this, 'addChoices'], 10, 2);
        $this->wpService->addFilter('acf/prepare_field/key=' . self::SLUG_FIELD_KEY, [$this, 'lockSavedSlug']);
        $this->wpService->addFilter('acf/prepare_field/key=' . self::USED_BY_FIELD_KEY, [$this, 'showUsedBy']);
    }

    /**
     * Loads a row for each taxonomy that the post type uses.
     *
     * @param mixed $value The stored value.
     * @param mixed $postId The ACF post id.
     * @return mixed The rows, by field key.
     */
    public function loadRows($value, $postId)
    {
        $postType = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId);

        if ($postType === null) {
            return $value;
        }

        $rows = [];

        foreach ($this->taxonomies->getConnected($postType) as $taxonomy) {
            $row = [self::USED_BY_FIELD_KEY => $this->getUsedByNotice($taxonomy, $postType)];

            foreach (self::ROW_FIELDS as $name => $fieldKey) {
                $row[$fieldKey] = $taxonomy[$name] ?? null;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Renders the rows as they were loaded, so only what is changed on the page is saved.
     *
     * @param array $field The field.
     */
    public function renderLoadedRows($field): void
    {
        printf(
            '<input type="hidden" name="%s" value="%s">',
            self::LOADED_ROWS_INPUT,
            $this->wpService->escAttr((string) json_encode($this->getRows($field['value'] ?? [])))
        );
    }

    /**
     * Stops taxonomies that would replace another one, or that WordPress cannot register.
     *
     * @param bool|string $isValid Whether the value is valid, or an error message.
     * @param mixed $value The submitted rows, by field key.
     * @return bool|string
     */
    public function validateRows($isValid, $value)
    {
        $postType = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($_POST['_acf_post_id'] ?? null);

        if ($isValid !== true || $postType === null) {
            return $isValid;
        }

        $all       = $this->taxonomies->getAll();
        $connected = $this->taxonomies->getConnected($postType);
        $loaded    = $this->taxonomies->getByKey($this->getLoadedRows() ?? []);
        $submitted = [];

        foreach ($this->getRows($value) as $row) {
            $slug  = (string) ($row[TaxonomyDefinitions::SLUG] ?? '');
            $key   = $this->taxonomies->getKey($slug);

            // ACF stops an empty slug, since the field is required.
            if ($slug === '') {
                continue;
            }

            $error = match (true) {
                isset($submitted[$key])  => $this->wpService->__('The taxonomy "%s" is added more than once.', 'municipio'),
                isset($connected[$key]),
                isset($loaded[$key])     => null,
                isset($all[$key])        => $this->wpService->__('The taxonomy "%s" already exists. Use "Connect existing taxonomies" to use it for this post type.', 'municipio'),
                $key === '',
                strlen($key) > self::KEY_MAX_LENGTH,
                $this->wpService->taxonomyExists($key) => $this->wpService->__('The slug "%s" cannot be used for a taxonomy. It is too long, or used by WordPress or a plugin.', 'municipio'),
                default                  => null,
            };

            if ($error !== null) {
                return sprintf($error, $this->wpService->escHtml($slug));
            }

            $submitted[$key] = true;
        }

        return true;
    }

    /**
     * Saves the fields to the list of taxonomies, instead of to the settings of the post type.
     *
     * @param mixed $check Null, unless another filter has saved the value.
     * @param mixed $value The submitted value.
     * @param mixed $postId The ACF post id.
     * @param array $field The field.
     * @return mixed True if the field was saved here, which stops ACF from saving it.
     */
    public function save($check, $value, $postId, $field)
    {
        $postType  = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId);
        $fieldName = array_search($field['key'] ?? null, PostTypeSettingsFields::TAXONOMY_FIELDS, strict: true);

        if ($check !== null || $postType === null || $fieldName === false) {
            return $check;
        }

        $value = $this->wpService->wpUnslash($value);

        if ($fieldName === PostTypeSettingsFields::TAXONOMIES) {
            $this->taxonomies->saveConnected($postType, $this->getRows($value), $this->getLoadedRows());
        } else {
            $this->taxonomies->connect($postType, array_filter((array) $value, is_string(...)));
        }

        return true;
    }

    /**
     * Adds the taxonomies that the post type does not use to the field that connects them.
     * The field is left out if there are none.
     *
     * @param array $fields The fields to render.
     * @param mixed $postId The ACF post id.
     * @return array The fields to render.
     */
    public function addChoices($fields, $postId)
    {
        $postType = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId);
        $fieldKey = PostTypeSettingsFields::TAXONOMY_FIELDS[PostTypeSettingsFields::CONNECT_TAXONOMIES];
        $index    = is_array($fields) ? array_search($fieldKey, array_column($fields, 'key'), strict: true) : false;

        if ($postType === null || $index === false) {
            return $fields;
        }

        $fields  = array_values($fields);
        $choices = array_map($this->getChoiceLabel(...), $this->taxonomies->getUnconnected($postType));

        if ($choices === []) {
            unset($fields[$index]);
        } else {
            $fields[$index]['choices'] = $choices;
        }

        return array_values($fields);
    }

    /**
     * Makes the slug of a saved taxonomy read-only, since it decides which terms belong to it.
     *
     * @param array|false $field The field, or false if it is hidden.
     * @return array|false
     */
    public function lockSavedSlug($field)
    {
        if (is_array($field) && !empty($field['value'])) {
            $field['readonly'] = 1;
        } elseif (is_array($field)) {
            $field['maxlength'] = self::KEY_MAX_LENGTH;
        }

        return $field;
    }

    /**
     * Shows which other post types use the taxonomy of a row. A new row has nothing to show.
     *
     * @param array|false $field The field, or false if it is hidden.
     * @return array|false
     */
    public function showUsedBy($field)
    {
        if (!is_array($field) || empty($field['value'])) {
            return false;
        }

        $field['message'] = $field['value'];

        return $field;
    }

    /**
     * Gets the notice about which post types use a taxonomy, and what removing it does.
     *
     * @param array<string, mixed> $taxonomy The taxonomy.
     * @param string $postType The post type whose settings page it is shown on.
     * @return string HTML.
     */
    private function getUsedByNotice(array $taxonomy, string $postType): string
    {
        $others = array_values(array_diff($taxonomy['connected_post_types'], [$postType]));

        if ($others === []) {
            return $this->wpService->escHtml($this->wpService->__(
                'Only used by this post type. Removing it here deletes the taxonomy, but its terms are kept in the database.',
                'municipio'
            ));
        }

        return sprintf(
            '<div class="acf-notice -warning"><p><strong>%s</strong> %s</p></div>',
            $this->wpService->escHtml(sprintf(
                $this->wpService->__('Also used by: %s.', 'municipio'),
                $this->getPostTypeNames($others)
            )),
            $this->wpService->escHtml($this->wpService->__(
                'Changes here apply to them too. Removing it here only disconnects it from this post type.',
                'municipio'
            ))
        );
    }

    /**
     * Gets the label of a taxonomy that can be connected, with the post types that use it.
     *
     * @param array<string, mixed> $taxonomy The taxonomy.
     */
    private function getChoiceLabel(array $taxonomy): string
    {
        $usedBy = $taxonomy['connected_post_types'] === []
            ? $this->wpService->__('not used', 'municipio')
            : sprintf($this->wpService->__('used by: %s', 'municipio'), $this->getPostTypeNames($taxonomy['connected_post_types']));

        return TaxonomyDefinitions::getDisplayName($taxonomy) . " ({$usedBy})";
    }

    /**
     * Gets the names of post types. A post type that is not registered is shown by its slug.
     *
     * @param string[] $postTypes The post types.
     */
    private function getPostTypeNames(array $postTypes): string
    {
        return implode(', ', array_map(
            fn (string $postType): string => $this->wpService->getPostTypeObject($postType)?->labels->name ?? $postType,
            $postTypes
        ));
    }

    /**
     * Gets the rows as they were when the page was loaded.
     *
     * @return array<array<string, mixed>>|null The rows, or null if they were not submitted.
     */
    private function getLoadedRows(): ?array
    {
        $json = $_POST[self::LOADED_ROWS_INPUT] ?? null;
        $rows = is_string($json) ? json_decode($this->wpService->wpUnslash($json), true) : null;

        return is_array($rows) ? array_filter($rows, is_array(...)) : null;
    }

    /**
     * Gets the submitted rows by the names of the details, instead of by field key.
     *
     * @param mixed $value The submitted rows.
     * @return array<array<string, mixed>>
     */
    private function getRows(mixed $value): array
    {
        $rows = [];

        foreach (is_array($value) ? $value : [] as $rowId => $submitted) {
            if ($rowId === 'acfcloneindex' || !is_array($submitted)) {
                continue;
            }

            $row = [];

            foreach (self::ROW_FIELDS as $name => $fieldKey) {
                if (array_key_exists($fieldKey, $submitted)) {
                    $row[$name] = $submitted[$fieldKey];
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
