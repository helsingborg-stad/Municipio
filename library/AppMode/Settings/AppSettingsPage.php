<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Contracts\AddOptionsSubPage;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;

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
        private AddAction&__ $wpService,
        private AddOptionsSubPage $acfService,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'registerOptionsPage']);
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
}
