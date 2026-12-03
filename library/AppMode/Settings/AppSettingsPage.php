<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Contracts\AddOptionsSubPage;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\GetPostTypes;

/**
 * Registers Settings → App, where editors manage the app: tabs, pages in the app, appearance and features.
 * The fields are defined in library/AcfFields/php/options-app-settings.php.
 */
class AppSettingsPage implements Hookable
{
    public const MENU_SLUG = 'municipio-app-settings';

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AddFilter&GetPostTypes&__ $wpService,
        private AddOptionsSubPage $acfService,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'registerOptionsPage']);
        $this->wpService->addFilter('acf/load_field/name=app_favorite_post_types', [$this, 'loadFavoritePostTypeChoices']);
    }

    /**
     * Register the options page under Settings.
     */
    public function registerOptionsPage(): void
    {
        $this->acfService->addOptionsSubPage([
            'page_title'  => $this->wpService->__('App settings', 'municipio'),
            'menu_title'  => $this->wpService->__('App', 'municipio'),
            'menu_slug'   => self::MENU_SLUG,
            'capability'  => 'manage_options',
            'parent_slug' => 'options-general.php',
        ]);
    }

    /**
     * Public post types as choices for favorites.
     *
     * @param array $field ACF field.
     */
    public function loadFavoritePostTypeChoices($field): array
    {
        $field = is_array($field) ? $field : [];

        $field['choices'] = [];
        foreach ($this->wpService->getPostTypes(['public' => true], 'objects') as $name => $postType) {
            if (in_array($name, ['attachment', 'page'], true)) {
                continue;
            }
            $field['choices'][$name] = $postType->labels->name ?? $name;
        }

        return $field;
    }
}
