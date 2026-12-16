<?php

namespace Municipio\Content;

use Municipio\Helper\PostTypeSettings;
use Municipio\Helper\WpService;
use Municipio\SchemaData\PostTypeSettings\LegacyCustomPostTypeSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\Upgrade\V78\Version78;

class CustomPostType
{
    private const FIELD_POST_TYPES = 'field_56b347f3ffb6c';
    private const FIELD_SLUG = 'field_56b3619c5defc';
    private const FIELD_DISPLAY_NAME = 'field_6912b0c4a7e51';
    private const POST_TYPE_KEY_MAX_LENGTH = 19;
    private const POST_TYPE_KEY_WP_MAX_LENGTH = 20;

    public function __construct()
    {
        //Registration of Custom Post Types
        add_action('init', array($this, 'registerCustomPostTypes'));

        // Before ACF saves the list of post types, at priority 10.
        add_action('acf/save_post', array($this, 'moveSettingsBeforeSave'), 1);

        // After ACF has saved.
        add_action('acf/save_post', array($this, 'resetRewriteRules'), 20);

        // Keep stored and runtime rewrite slugs consistent with WordPress rewrite paths.
        add_filter('acf/update_value/key=field_56b36c01e0619', static function ($value, $post_id, $field) {
            return sanitize_title($value);
        }, 10, 3);

        // Display name is a label, not a slug: strip tags and whitespace but keep casing and characters.
        add_filter('acf/update_value/key=' . self::FIELD_DISPLAY_NAME, static function ($value) {
            return sanitize_text_field((string) $value);
        }, 10, 1);

        //Use page or single template
        add_filter('single_template', array($this, 'setPageTemplate'), 20);

        // The slug decides which posts belong to the post type, so it cannot be changed once saved.
        // Applied twice, so a new slug is never longer than what is kept when it is loaded.
        add_filter('acf/update_value/key=' . self::FIELD_SLUG, static function ($value) {
            return self::getPostTypeKey(self::getPostTypeKey((string) $value));
        }, 10, 1);
        // Until the V78 upgrade has run, the stored value is a name that can be longer than a slug.
        add_filter('acf/load_value/key=' . self::FIELD_SLUG, static function ($value) {
            return self::getPostTypeKey((string) $value);
        }, 10, 1);
        add_filter('acf/prepare_field/key=' . self::FIELD_SLUG, array($this, 'lockSavedSlug'));
    }

    /**
     * Registers post type
     * @return void
     */
    public function registerCustomPostTypes()
    {
        $typeDefinitions = self::getTypeDefinitions();

        if (empty($typeDefinitions)) {
            return;
        }

        foreach ($typeDefinitions as $typeDefinition) {
            $displayName = self::getDisplayName($typeDefinition);

            $labels = array(
                'name'               => $displayName,
                'singular_name'      => $displayName,
                'menu_name'          => $displayName,
                'name_admin_bar'     => $displayName,
                'add_new'            => __('Add new', 'municipio'),
                'add_new_item'       => sprintf(__('Add new %s', 'municipio'), $displayName),
                'new_item'           => sprintf(__('New %s', 'municipio'), $displayName),
                'edit_item'          => sprintf(__('Edit %s', 'municipio'), $displayName),
                'view_item'          => sprintf(__('View %s', 'municipio'), $displayName),
                'all_items'          => sprintf(__('All %s', 'municipio'), $displayName),
                'search_items'       => sprintf(__('Search %s', 'municipio'), $displayName),
                'parent_item_colon'  => sprintf(__('Parent %s', 'municipio'), $displayName),
                'not_found'          => sprintf(__('No %s found', 'municipio'), $displayName),
                'not_found_in_trash' => sprintf(__('No %s found in trash', 'municipio'), $displayName)
            );

            $labels = apply_filters('Municipio/CustomPostType/labels', $labels, $typeDefinition);

            $supports = array('title', 'editor');

            if (!empty($typeDefinition['supports'])) {
                $supports = array_merge($typeDefinition['supports'], $supports);
            }

            $rewrite = ['with_front' => $typeDefinition['with_front']];
            $slug = !empty($typeDefinition['slug'])
                ? sanitize_title($typeDefinition['slug'])
                : '';

            if (!empty($slug)) {
                $rewrite['slug'] = $slug;
            }

            $postType = $typeDefinition['post_type_name'];
            $restBase = $slug ?: $typeDefinition['rest_base'] ?: $postType;

            $args = array(
                'labels'          => $labels,
                'public'          => $typeDefinition['public'],
                // Always shown in the admin, since the settings page of the post type is in its menu.
                'show_ui'         => true,
                'show_in_menu'    => $this->showInMenu($typeDefinition),
                'rewrite'         => $rewrite,
                'capability_type' => 'post',
                'hierarchical'    => $typeDefinition['hierarchical'],
                'supports'        => $supports,
                'menu_position'   => $typeDefinition['menu_position'],
                'has_archive'     => true,
                'show_in_rest'    => true,
                'rest_base'       => $restBase,
            );

            //Get custom menu icon
            if (isset($typeDefinition['menu_icon']['id'])) {
                $image_filepath = get_attached_file($typeDefinition['menu_icon']['id']);

                if (is_admin() && file_exists($image_filepath)) {
                    $args['menu_icon'] = 'data:image/svg+xml;base64,' . base64_encode(
                        file_get_contents($image_filepath)
                    );
                }
            }

            register_post_type($postType, $args);
        }
    }

    /**
     * Get the name shown in labels for a post type definition.
     *
     * Uses the optional display name when set, otherwise the post type slug.
     * The display name can be changed without affecting existing posts.
     *
     * @param array $typeDefinition Post type definition.
     * @return string
     */
    public static function getDisplayName(array $typeDefinition): string
    {
        $displayName = trim((string) ($typeDefinition['display_name'] ?? ''));

        return $displayName !== '' ? $displayName : (string) ($typeDefinition['post_type_name'] ?? '');
    }

    /**
     * Get the post type key for a post type name.
     *
     * Must stay identical to how WordPress has always registered the post types, otherwise
     * existing posts end up under an unregistered post type. Applying it to an existing key
     * returns the same key.
     *
     * Letters that are not Latin are percent-encoded by sanitize_title(), and WordPress removes
     * the percent signs when it registers the post type. That makes the key longer than the
     * shortened name, so it can have the 20 characters that WordPress allows.
     *
     * @param string        $postTypeName  Post type name or key.
     * @param callable|null $sanitizeTitle Sanitizer, defaults to sanitize_title().
     * @param callable|null $hasSettings   Whether a key has stored settings, defaults to looking for its display name.
     * @return string
     */
    public static function getPostTypeKey(
        string $postTypeName,
        ?callable $sanitizeTitle = null,
        ?callable $hasSettings = null,
    ): string {
        $sanitizeTitle ??= 'sanitize_title';
        $hasSettings   ??= static fn (string $key): bool => get_option(PostTypeSettingsFields::getOptionName($key, 'display_name'), null) !== null;

        // A key this long would be shortened like a name. The V78 upgrade gave every key a display name.
        if (preg_match('/^[a-z0-9_-]{' . self::POST_TYPE_KEY_WP_MAX_LENGTH . '}$/', $postTypeName) === 1 && $hasSettings($postTypeName)) {
            return $postTypeName;
        }

        $title = (string) $sanitizeTitle(substr($postTypeName, 0, self::POST_TYPE_KEY_MAX_LENGTH));
        $key   = (string) preg_replace('/[^a-z0-9_-]/', '', strtolower($title));

        // WordPress has never registered longer keys, so there are no posts to keep.
        return strlen($key) > self::POST_TYPE_KEY_WP_MAX_LENGTH
            ? rtrim(substr($key, 0, self::POST_TYPE_KEY_MAX_LENGTH), '-')
            : $key;
    }

    /**
     * Gets the post types listed on the post types page of the theme, with their settings.
     *
     * @return array<array<string, mixed>> The post type definitions.
     */
    public static function getTypeDefinitions(): array
    {
        $rows = function_exists('get_field') ? get_field('avabile_dynamic_post_types', 'option') : [];

        $typeDefinitions = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            // Made into a slug when it is loaded.
            $postType = (string) ($row['post_type_name'] ?? '');

            if ($postType !== '') {
                $typeDefinitions[] = self::getTypeDefinition($postType, PostTypeSettings::get()->get($postType));
            }
        }

        return $typeDefinitions;
    }

    /**
     * Gets the definition of a post type from its stored settings.
     *
     * A post type that was just added has no stored settings, so every setting needs a default
     * value here. They are the same as on the settings page.
     *
     * @param string               $postType Post type slug.
     * @param array<string, mixed> $settings Stored settings of the post type.
     * @return array<string, mixed>
     */
    public static function getTypeDefinition(string $postType, array $settings): array
    {
        $menuIconId = $settings['menu_icon'] ?? null;

        return [
            'post_type_name'         => $postType,
            'display_name'           => (string) ($settings['display_name'] ?? ''),
            'slug'                   => (string) ($settings['slug'] ?? ''),
            'rest_base'              => (string) ($settings[PostTypeSettingsFields::REST_BASE] ?? ''),
            'with_front'             => (bool) ($settings['with_front'] ?? true),
            'menu_icon'              => is_numeric($menuIconId) ? ['id' => (int) $menuIconId] : false,
            'menu_position'          => (int) ($settings['menu_position'] ?? 25),
            'public'                 => (bool) ($settings['public'] ?? true),
            'hierarchical'           => (bool) ($settings['hierarchical'] ?? true),
            'place_under_pages_menu' => (bool) ($settings['place_under_pages_menu'] ?? false),
            'supports'               => array_values(array_filter((array) ($settings['supports'] ?? []))),
        ];
    }

    /**
     * Makes the slug of a saved post type read-only.
     *
     * @param array|false $field The field, or false if it is hidden.
     * @return array|false
     */
    public function lockSavedSlug($field)
    {
        if (is_array($field) && !empty($field['value'])) {
            $field['readonly'] = 1;
        } elseif (is_array($field)) {
            $field['maxlength'] = self::POST_TYPE_KEY_MAX_LENGTH;
        }

        return $field;
    }

    /**
     * Moves the settings that are still stored in the list of post types, before it is saved.
     *
     * The upgrade that moves them only runs on front end requests. They are stored by row number,
     * so saving the list with a row removed or moved would give post types each other's settings.
     *
     * @return void
     */
    public function moveSettingsBeforeSave()
    {
        if ($this->isSavingPostTypeList() && !(new LegacyCustomPostTypeSettings(WpService::get()))->isMigrated()) {
            (new Version78(WpService::get(), $GLOBALS['wpdb']))->upgradeToVersion();
        }
    }

    /**
     * Makes WordPress rebuild the rewrite rules on the next request, when the saved post types
     * are registered. Flushing them now would use the post types as they were before saving.
     *
     * @param mixed $postId The ACF post id.
     * @return void
     */
    public function resetRewriteRules($postId)
    {
        if ($this->isSavingPostTypeList() || PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId) !== null) {
            delete_option('rewrite_rules');
        }
    }

    /**
     * Whether the list of post types was submitted. ACF has verified the nonce by then.
     */
    private function isSavingPostTypeList(): bool
    {
        return isset($_POST['acf'][self::FIELD_POST_TYPES]);
    }

    /**
     * Use page template for hierarchical custom post types
     * @param  string $template_path Path to post type template
     * @return string
     */
    public function setPageTemplate($template_path)
    {
        // Exclude post types
        $excludedPostTypes = array();
        if (has_filter('Municipio/CustomPostType/ExcludedPostTypes')) {
            $excludedPostTypes = apply_filters('Municipio/CustomPostType/ExcludedPostTypes', $excludedPostTypes);
        }

        if ($post_type = get_post_type()) {
            $post_type_object = get_post_type_object($post_type);

            if (is_object($post_type_object) && $post_type_object->hierarchical == true && $post_type_object->_builtin == false && !in_array($post_type_object->name, $excludedPostTypes)) {
                $template_path = \Municipio\Helper\Template::locateTemplate('page');
            }
        }

        return($template_path);
    }

    /**
     * Place custom post types under specific menu
     * @param  string $type_definition Array of post type settings
     * @return boolean|string
     */
    public function showInMenu($type_definition)
    {
        if (!empty($type_definition['place_under_pages_menu'])) {
            if (!empty($this->hasNestedPagesMenu())) {
                return 'nestedpages';
            }

            return 'edit.php?post_type=page';
        }

        return true;
    }

    /**
     * Returns a boolean based on Nested Pages options
     * @return boolean
     */
    public function hasNestedPagesMenu()
    {
        // The options remain when the plugin is deactivated, but its menu does not.
        if (!defined('NESTEDPAGES_DIR')) {
            return false;
        }

        $nestedPagesOptions = get_option('nestedpages_posttypes');

        if (!empty($nestedPagesOptions) && is_array($nestedPagesOptions) && array_key_exists('page', $nestedPagesOptions)) {
            if (!empty($nestedPagesOptions['page']['replace_menu'])) {
                return true;
            }
        }
        return false;
    }
}
