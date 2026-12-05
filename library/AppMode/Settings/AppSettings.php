<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Contracts\GetField;

/**
 * App settings read from the ACF options page Settings → App (fields "app_*").
 */
class AppSettings implements AppSettingsInterface
{
    public const DEFAULT_USER_AGENT_TOKEN = 'MunicipioApp';

    private const COLORS = ['primary', 'secondary'];

    private const TAB_STYLES = ['icon_label', 'icon'];

    private array $cache = [];

    /**
     * Constructor.
     */
    public function __construct(private GetField $acfService)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(): bool
    {
        return $this->getBool('app_enabled', false) && $this->getTabs() !== [];
    }

    /**
     * @inheritDoc
     */
    public function getAppName(): string
    {
        return trim((string) $this->get('app_name'));
    }

    /**
     * @inheritDoc
     */
    public function getStartUrl(): string
    {
        return is_string($this->get('app_start_page')) ? $this->get('app_start_page') : '';
    }

    /**
     * @inheritDoc
     */
    public function getUserAgentToken(): string
    {
        return trim((string) $this->get('app_user_agent_token')) ?: self::DEFAULT_USER_AGENT_TOKEN;
    }

    /**
     * @inheritDoc
     */
    public function getTabs(): array
    {
        $rows = $this->get('app_tabs');

        if (!is_array($rows)) {
            return [];
        }

        $tabs = [];

        foreach ($rows as $row) {
            $href  = is_array($row) && is_string($row['link'] ?? null) ? $row['link'] : '';
            $label = is_array($row) ? trim((string) ($row['label'] ?? '')) : '';

            if ($href === '' || $label === '') {
                continue;
            }

            $tabs[] = [
                'label'       => $label,
                'href'        => $href,
                'description' => trim((string) ($row['title'] ?? '')),
                'icon'        => ['icon' => is_string($row['icon'] ?? null) ? $row['icon'] : ''],
            ];
        }

        return $tabs;
    }

    /**
     * @inheritDoc
     */
    public function limitsPages(): bool
    {
        return $this->get('app_pages_scope') === 'selected';
    }

    /**
     * @inheritDoc
     */
    public function getPageUrls(): array
    {
        $pages = $this->get('app_pages');

        return is_array($pages) ? array_values(array_filter($pages, 'is_string')) : [];
    }

    /**
     * @inheritDoc
     */
    public function includesSubPages(): bool
    {
        return $this->getBool('app_pages_include_children', true);
    }

    /**
     * @inheritDoc
     */
    public function getBarColor(): string
    {
        return $this->oneOf($this->get('app_bar_color'), self::COLORS, 'secondary');
    }

    /**
     * @inheritDoc
     */
    public function getActiveTabColor(): string
    {
        return $this->oneOf($this->get('app_tab_active_color'), self::COLORS, 'secondary');
    }

    /**
     * @inheritDoc
     */
    public function getTabStyle(): string
    {
        return $this->oneOf($this->get('app_tab_style'), self::TAB_STYLES, 'icon_label');
    }

    /**
     * @inheritDoc
     */
    public function getFavoritePostTypes(): array
    {
        if (!$this->getBool('app_favorites_enabled', true)) {
            return [];
        }

        $postTypes = $this->get('app_favorite_post_types');

        if ($postTypes === null) {
            return ['event'];
        }

        return is_array($postTypes) ? array_values(array_filter($postTypes, 'is_string')) : [];
    }

    /**
     * @inheritDoc
     */
    public function isShareEnabled(): bool
    {
        return $this->getBool('app_share_enabled', true);
    }

    /**
     * @inheritDoc
     */
    public function isInstallable(): bool
    {
        return $this->getBool('app_pwa_enabled', false);
    }

    /**
     * @inheritDoc
     */
    public function getIconId(): int
    {
        $icon = $this->get('app_icon');

        return is_array($icon) ? (int) ($icon['ID'] ?? $icon['id'] ?? 0) : (int) $icon;
    }

    /**
     * Read an option field once per request.
     */
    private function get(string $name): mixed
    {
        if (!array_key_exists($name, $this->cache)) {
            $this->cache[$name] = $this->acfService->getField($name, 'option');
        }

        return $this->cache[$name];
    }

    /**
     * A true/false field, with a default for fields that have not been saved yet.
     */
    private function getBool(string $name, bool $default): bool
    {
        $value = $this->get($name);

        return $value === null || $value === '' ? $default : (bool) $value;
    }

    private function oneOf(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }
}
