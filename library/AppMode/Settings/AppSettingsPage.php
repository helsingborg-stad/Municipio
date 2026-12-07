<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Contracts\AddOptionsSubPage;
use Municipio\HooksRegistrar\Hookable;
use Municipio\AppMode\AppMode;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpService\Contracts\AddFilter;
use WpService\Contracts\AddQueryArg;
use WpService\Contracts\EscHtml;
use WpService\Contracts\EscUrl;
use WpService\Contracts\HomeUrl;

/**
 * Registers Settings → App, where editors manage the app: tabs, pages in the app, appearance and features.
 * The fields are defined in library/AcfFields/php/options-app-settings.php.
 */
class AppSettingsPage implements Hookable
{
    public const MENU_SLUG = 'municipio-app-settings';

    /**
     * The message field that shows the link for the app and a preview.
     */
    public const APP_LINK_FIELD = 'field_6b0a7a0000008';

    /**
     * Constructor.
     */
    public function __construct(
        private AddAction&AddFilter&AddQueryArg&HomeUrl&EscUrl&EscHtml&__ $wpService,
        private AddOptionsSubPage $acfService,
        private AppSettingsInterface $settings,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'registerOptionsPage']);
        $this->wpService->addFilter('acf/load_field/key=' . self::APP_LINK_FIELD, [$this, 'loadAppLink']);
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
     * The start page with ?app=1: the link to give the developer of the app, and a preview in a new tab.
     *
     * @param array $field ACF message field.
     */
    public function loadAppLink($field): array
    {
        $field   = is_array($field) ? $field : [];
        $appLink = $this->wpService->addQueryArg(AppMode::QUERY_ARG, '1', $this->settings->getStartUrl() ?: $this->wpService->homeUrl('/'));
        $url     = $this->wpService->escUrl($appLink);

        $field['message'] = '<p>' . $this->wpService->escHtml($this->wpService->__('Give this link to the developer of the app. The app opens it, and adds its identifier to its user agent.', 'municipio')) . '</p>'
            . '<p><code>' . $url . '</code></p>'
            . '<p><a class="button" href="' . $url . '" target="_blank" rel="noopener">' . $this->wpService->escHtml($this->wpService->__('Preview the app', 'municipio')) . '</a></p>'
            . '<p class="description">' . $this->wpService->escHtml($this->wpService->__('Opens the site as the app in a new tab. This browser stays in app mode until you choose "Show the website" in the bar at the top.', 'municipio')) . '</p>';

        return $field;
    }
}
