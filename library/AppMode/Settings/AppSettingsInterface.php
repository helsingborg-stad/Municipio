<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

/**
 * Settings for app mode, managed in Settings → App.
 */
interface AppSettingsInterface
{
    /**
     * Whether app mode is turned on for the site.
     */
    public function isEnabled(): bool;

    /**
     * The app's name, shown in the app bar on the start page.
     */
    public function getAppName(): string;

    /**
     * Url of the page the app opens on, or an empty string.
     */
    public function getStartUrl(): string;

    /**
     * Token in the app WebView's user agent that identifies the app.
     */
    public function getUserAgentToken(): string;

    /**
     * Tabs in the tab bar.
     *
     * @return array<array{label: string, href: string, description: string, icon: array{icon: string}}>
     */
    public function getTabs(): array;

    /**
     * Whether only the tabs and the selected pages are part of the app.
     * Links to other pages then open in the phone's browser.
     */
    public function limitsPages(): bool;

    /**
     * Urls of pages that are part of the app, besides the tabs.
     *
     * @return string[]
     */
    public function getPageUrls(): array;

    /**
     * Whether sub pages of the selected pages are part of the app.
     */
    public function includesSubPages(): bool;

    /**
     * Colour of the app bar: "primary" or "secondary".
     */
    public function getBarColor(): string;

    /**
     * Colour of the active tab: "primary" or "secondary".
     */
    public function getActiveTabColor(): string;

    /**
     * Tab bar style: "icon_label" or "icon".
     */
    public function getTabStyle(): string;

    /**
     * Post types that can be saved as favorites (empty when favorites are turned off).
     *
     * @return string[]
     */
    public function getFavoritePostTypes(): array;

    /**
     * Whether the share button is shown.
     */
    public function isShareEnabled(): bool;

    /**
     * Whether the app can be installed on the phone's home screen (web app / PWA).
     */
    public function isInstallable(): bool;

    /**
     * Attachment id of the app icon (square, at least 512 × 512 px), or 0 to use the site icon.
     */
    public function getIconId(): int;
}
