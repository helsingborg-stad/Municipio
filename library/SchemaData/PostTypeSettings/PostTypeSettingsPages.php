<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use AcfService\Contracts\AddOptionsSubPage;
use Closure;
use Municipio\Content\CustomPostType;
use Municipio\Content\CustomTaxonomy;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetPostTypes;

/**
 * Adds a settings page to the admin menu of the post types the theme manages, for its schema type,
 * import source, dates, easy reading and registration.
 *
 * Post types registered by plugins are left alone, since their settings could change how they work.
 */
class PostTypeSettingsPages implements Hookable
{
    private const CAPABILITY = 'manage_options';

    /**
     * Built in post types that get a settings page. Other built in post types never get one.
     */
    private const BUILT_IN_POST_TYPES = ['post', 'page'];

    /**
     * The internal post types of ACF start with this prefix. They never get a settings page.
     */
    private const ACF_POST_TYPE_PREFIX = 'acf-';

    /**
     * Constructor.
     *
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings
     * @param AddAction&AddFilter&GetOption&GetPostTypes&__ $wpService
     * @param AddOptionsSubPage $acfService
     * @param Closure(): string[]|null $getThemePostTypes Gets the post types registered on the
     *                                                    post types page of the theme.
     * @param Closure(): bool|null $isNestedPagesActive Whether the Nested Pages plugin is active.
     * @param Closure(): string[]|null $getTaxonomyPostTypes Gets the post types that use a taxonomy of the theme.
     */
    public function __construct(
        private PostTypeSettingsRepositoryInterface $postTypeSettings,
        private AddAction&AddFilter&GetOption&GetPostTypes&__ $wpService,
        private AddOptionsSubPage $acfService,
        private ?Closure $getThemePostTypes = null,
        private ?Closure $isNestedPagesActive = null,
        private ?Closure $getTaxonomyPostTypes = null,
    ) {
        $this->getTaxonomyPostTypes ??= static fn (): array => array_merge(...array_map(
            static fn ($definition): array => (array) ($definition['connected_post_types'] ?: []),
            CustomTaxonomy::getTypeDefinitions()
        ));
        $this->isNestedPagesActive ??= static fn (): bool => defined('NESTEDPAGES_DIR');
        $this->getThemePostTypes ??= static fn (): array => array_map(
            static fn ($definition): string => $definition['post_type_name'],
            CustomPostType::getTypeDefinitions()
        );
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        // Last on init, so post types registered on init are included, at any priority.
        $this->wpService->addAction('init', [$this, 'registerPages'], PHP_INT_MAX);
        $this->wpService->addFilter('acf/location/rule_match/options_page', [$this, 'matchLocation'], 10, 3);
        // Before the stored value and the field's default value are loaded.
        $this->wpService->addFilter('acf/pre_load_value', [$this, 'loadUnsavedValue'], 10, 3);
        $this->wpService->addFilter('acf/pre_render_fields', [$this, 'filterFields'], 10, 2);
    }

    /**
     * Registers the settings page of every post type that gets one.
     */
    public function registerPages(): void
    {
        $themePostTypes    = ($this->getThemePostTypes)();
        $taxonomyPostTypes = ($this->getTaxonomyPostTypes)();

        foreach ($this->wpService->getPostTypes(['show_ui' => true], 'objects') as $postType) {
            if (!$this->hasSettingsPage($postType, $themePostTypes, $taxonomyPostTypes)) {
                continue;
            }

            $parentSlug = $this->getParentSlug($postType);
            $label      = (string) ($postType->labels->name ?? $postType->label ?? $postType->name);
            $title      = sprintf($this->wpService->__('%s settings', 'municipio'), $label);
            $isOwnMenu  = $postType->show_in_menu === true;

            $this->acfService->addOptionsSubPage([
                'page_title'      => $title,
                'menu_title'      => $isOwnMenu ? $this->wpService->__('Settings', 'municipio') : $title,
                'menu_slug'       => PostTypeSettingsFields::getMenuSlug($postType->name),
                'parent_slug'     => $parentSlug,
                'capability'      => self::CAPABILITY,
                'post_id'         => PostTypeSettingsFields::getOptionsPostId($postType->name),
            ]);
        }
    }

    /**
     * Matches the field group location to the settings page of every post type.
     *
     * @param bool $result Whether the rule matches.
     * @param array $rule The location rule.
     * @param array $screen The screen.
     * @return bool Whether the rule matches.
     */
    public function matchLocation($result, $rule, $screen)
    {
        if (($rule['value'] ?? null) !== PostTypeSettingsFields::LOCATION_VALUE) {
            return $result;
        }

        $optionsPage = $screen['options_page'] ?? '';
        $isMatch     = is_string($optionsPage) && str_starts_with($optionsPage, PostTypeSettingsFields::MENU_SLUG_PREFIX);

        return ($rule['operator'] ?? '==') === '!=' ? !$isMatch : $isMatch;
    }

    /**
     * Shows only the settings that a post type can have on its settings page.
     *
     * Posts and pages only have their taxonomies, and the dates and easy reading on the General tab. Schema types and
     * imports are not offered for built in post types. How a post type is registered, and its age
     * notification, can only be set for the post types registered on the post types page of the theme.
     *
     * @param array $fields The fields to render.
     * @param mixed $postId The ACF post id.
     * @return array The fields to render.
     */
    public function filterFields($fields, $postId)
    {
        $postType = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId);

        if (!is_array($fields) || $postType === null) {
            return $fields;
        }

        if (in_array($postType, self::BUILT_IN_POST_TYPES, strict: true)) {
            $shownKeys = [
                PostTypeSettingsFields::GENERAL_TAB_KEY,
                PostTypeSettingsFields::TAXONOMIES_TAB_KEY,
                ...array_values(PostTypeSettingsFields::TAXONOMY_FIELDS),
            ];
            $isShown   = static fn (array $field): bool => in_array($field['key'] ?? null, $shownKeys, strict: true)
                || in_array($field['name'] ?? null, PostTypeSettingsFields::GENERAL_FIELDS, strict: true);
        } elseif (!in_array($postType, ($this->getThemePostTypes)(), strict: true)) {
            $isShown = static fn (array $field): bool => ($field['key'] ?? null) !== PostTypeSettingsFields::POST_TYPE_TAB_KEY
                && !in_array($field['name'] ?? null, PostTypeSettingsFields::THEME_POST_TYPE_FIELDS, strict: true);
        } else {
            return $fields;
        }

        return array_values(array_filter($fields, static fn ($field): bool => !is_array($field)
            || ($field['parent'] ?? null) !== PostTypeSettingsFields::FIELD_GROUP_KEY
            || $isShown($field)));
    }

    /**
     * Shows a setting that has not been saved on the settings page yet, e.g. one not migrated
     * from the former central settings pages, so that saving the page keeps it.
     *
     * @param mixed $value Null, unless another filter has loaded the value.
     * @param mixed $postId The ACF post id.
     * @param array $field The field.
     * @return mixed The setting, or null to let ACF load the stored value or the field's default value.
     */
    public function loadUnsavedValue($value, $postId, $field)
    {
        $postType  = PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId($postId);
        $fieldName = $field['name'] ?? null;

        if ($value !== null || $postType === null || !is_string($fieldName) || $fieldName === '') {
            return $value;
        }

        if ($this->wpService->getOption(PostTypeSettingsFields::getOptionName($postType, $fieldName), null) !== null) {
            return null;
        }

        return $this->postTypeSettings->get($postType)[$fieldName] ?? null;
    }

    /**
     * Whether a post type gets a settings page.
     *
     * Posts, pages and the post types registered on the post types page of the theme get one,
     * in the admin menu they are shown in. Other post types of plugins only get one if they
     * already have settings or use a taxonomy of the theme, so they can be changed. Other built in post types and the internal
     * post types of ACF never get one.
     *
     * @param string[] $themePostTypes The post types registered on the post types page of the theme.
     * @param string[] $taxonomyPostTypes The post types that use a taxonomy of the theme.
     */
    private function hasSettingsPage(object $postType, array $themePostTypes, array $taxonomyPostTypes): bool
    {
        if (($postType->_builtin ?? false) === true) {
            return in_array($postType->name, self::BUILT_IN_POST_TYPES, strict: true) && $this->getParentSlug($postType) !== null;
        }

        if (str_starts_with($postType->name, self::ACF_POST_TYPE_PREFIX) || $this->getParentSlug($postType) === null) {
            return false;
        }

        return in_array($postType->name, $themePostTypes, strict: true)
            || in_array($postType->name, $taxonomyPostTypes, strict: true)
            || $this->postTypeSettings->get($postType->name) !== [];
    }

    /**
     * Gets the admin menu that the settings page of a post type is added to.
     *
     * @return string|null The parent slug, or null if the post type has no admin menu.
     */
    private function getParentSlug(object $postType): ?string
    {
        if ($postType->show_in_menu === true) {
            return $this->getNestedPagesMenuSlug($postType->name)
                ?? ($postType->name === 'post' ? 'edit.php' : "edit.php?post_type={$postType->name}");
        }

        if (is_string($postType->show_in_menu) && $postType->show_in_menu !== '') {
            return $postType->show_in_menu;
        }

        return null;
    }

    /**
     * Gets the menu that the Nested Pages plugin replaces the menu of a post type with.
     *
     * Nested Pages removes the menu of the post type and copies its submenu to its own menu,
     * before ACF adds options pages. A settings page added to the removed menu is not shown.
     *
     * @return string|null The menu slug, or null if the menu of the post type is not replaced.
     */
    private function getNestedPagesMenuSlug(string $postType): ?string
    {
        if (!($this->isNestedPagesActive)()) {
            return null;
        }

        $settings    = $this->wpService->getOption('nestedpages_posttypes', []);
        $replaceMenu = is_array($settings) ? ($settings[$postType]['replace_menu'] ?? false) : false;

        if ($replaceMenu !== true && $replaceMenu !== 'true') {
            return null;
        }

        return $postType === 'page' ? 'nestedpages' : "nestedpages-{$postType}";
    }
}
