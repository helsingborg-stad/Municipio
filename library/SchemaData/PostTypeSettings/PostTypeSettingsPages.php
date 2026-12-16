<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use AcfService\Contracts\AddOptionsSubPage;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetPostTypes;

/**
 * Adds a settings page to the admin menu of every post type, for its schema type and import source.
 */
class PostTypeSettingsPages implements Hookable
{
    private const CAPABILITY = 'manage_options';

    /**
     * Built in post types that get a settings page. Other built in post types are internal.
     */
    private const BUILT_IN_POST_TYPES = ['post', 'page'];

    /**
     * Attachments only get a settings page if they already have settings, since the former
     * settings pages offered them. It is added to the Media menu.
     */
    private const ATTACHMENT = 'attachment';

    /**
     * Constructor.
     *
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings
     * @param AddAction&AddFilter&GetOption&GetPostTypes&__ $wpService
     * @param AddOptionsSubPage $acfService
     */
    public function __construct(
        private PostTypeSettingsRepositoryInterface $postTypeSettings,
        private AddAction&AddFilter&GetOption&GetPostTypes&__ $wpService,
        private AddOptionsSubPage $acfService,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        // Late, so post types registered on init are included.
        $this->wpService->addAction('init', [$this, 'registerPages'], 99);
        $this->wpService->addFilter('acf/location/rule_match/options_page', [$this, 'matchLocation'], 10, 3);
        // Before the stored value and the field's default value are loaded.
        $this->wpService->addFilter('acf/pre_load_value', [$this, 'loadUnsavedValue'], 10, 3);
    }

    /**
     * Registers the settings page of every post type that has an admin menu.
     */
    public function registerPages(): void
    {
        foreach ($this->wpService->getPostTypes(['show_ui' => true], 'objects') as $postType) {
            if (!$this->hasSettingsPage($postType)) {
                continue;
            }

            $parentSlug = $this->getParentSlug($postType);
            $label      = (string) ($postType->labels->name ?? $postType->label ?? $postType->name);
            $title      = sprintf($this->wpService->__('%s settings', 'municipio'), $label);
            $isOwnMenu  = $postType->show_in_menu === true && $postType->name !== self::ATTACHMENT;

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
     * Post types with their own admin menu get one. Post types shown in another menu, such as
     * the modules of Modularity, and attachments only get one if they already have settings,
     * so they can be changed.
     */
    private function hasSettingsPage(object $postType): bool
    {
        if ($postType->name === self::ATTACHMENT) {
            return $this->postTypeSettings->get($postType->name) !== [];
        }

        if (($postType->_builtin ?? false) === true && !in_array($postType->name, self::BUILT_IN_POST_TYPES, strict: true)) {
            return false;
        }

        if ($postType->show_in_menu === true) {
            return true;
        }

        return $this->getParentSlug($postType) !== null && $this->postTypeSettings->get($postType->name) !== [];
    }

    /**
     * Gets the admin menu that the settings page of a post type is added to.
     *
     * @return string|null The parent slug, or null if the post type has no admin menu.
     */
    private function getParentSlug(object $postType): ?string
    {
        if ($postType->name === self::ATTACHMENT) {
            return 'upload.php';
        }

        if ($postType->show_in_menu === true) {
            return $postType->name === 'post' ? 'edit.php' : "edit.php?post_type={$postType->name}";
        }

        if (is_string($postType->show_in_menu) && $postType->show_in_menu !== '') {
            return $postType->show_in_menu;
        }

        return null;
    }
}
