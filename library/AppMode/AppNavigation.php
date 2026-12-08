<?php

declare(strict_types=1);

namespace Municipio\AppMode;

/**
 * Resolves the tab bar and app bar for the current url from the tab bar menu items.
 *
 * - The active tab is the item whose url is the longest match of the current path.
 *   The home item only matches the home page itself.
 * - On a tab, the app bar title is the item's description, or its label.
 * - A page below a tab gets its own title (like the app: an event's or an info page's title), and a back
 *   link to the tab.
 * - Pages outside all tabs get the fallback title and a back link to the home page.
 */
class AppNavigation
{
    /**
     * @param array  $items       Top level menu items with at least 'label' and 'href'.
     * @param string $currentUrl  The current url.
     * @param string $homeUrl     The site home url.
     * @param string $fallbackTitle Title when no tab matches (e.g. the page title).
     */
    public function __construct(
        private array $items,
        private string $currentUrl,
        private string $homeUrl,
        private string $fallbackTitle = '',
    ) {
    }

    /**
     * The tab bar items, with 'active' set on the matching item.
     */
    public function getTabs(): array
    {
        $activeIndex = $this->getActiveIndex();

        return array_values(array_map(
            static fn(array $item, int $index) => ['active' => $index === $activeIndex] + $item,
            array_values($this->items),
            array_keys(array_values($this->items)),
        ));
    }

    /**
     * The app bar: title and an optional back url.
     *
     * @return array{title: string, backUrl: ?string}
     */
    public function getBar(): array
    {
        $activeIndex = $this->getActiveIndex();

        if ($activeIndex === null) {
            // A page outside the tabs (e.g. a link from content): go back home.
            return ['title' => $this->fallbackTitle, 'backUrl' => $this->homeUrl];
        }

        $active   = array_values($this->items)[$activeIndex];
        $tabTitle = trim((string) ($active['description'] ?? '')) ?: (string) ($active['label'] ?? '');

        if ($this->normalizePath((string) $active['href']) === $this->getCurrentPath()) {
            return ['title' => $tabTitle, 'backUrl' => null];
        }

        // A page below a tab: its own title, and back to the tab.
        return [
            'title'   => trim($this->fallbackTitle) ?: $tabTitle,
            'backUrl' => (string) $active['href'],
        ];
    }

    /**
     * Index of the active item, or null when no item matches.
     */
    private function getActiveIndex(): ?int
    {
        $currentPath = $this->getCurrentPath();
        $homePath    = $this->normalizePath($this->homeUrl);
        $bestIndex   = null;
        $bestLength  = -1;

        foreach (array_values($this->items) as $index => $item) {
            $itemPath = $this->normalizePath((string) ($item['href'] ?? ''));

            if ($itemPath === null) {
                continue;
            }

            $matches = $itemPath === $homePath
                ? $currentPath === $homePath
                : ($currentPath === $itemPath || str_starts_with((string) $currentPath, $itemPath));

            if ($matches && strlen($itemPath) > $bestLength) {
                $bestIndex  = $index;
                $bestLength = strlen($itemPath);
            }
        }

        return $bestIndex;
    }

    private function getCurrentPath(): ?string
    {
        return $this->normalizePath($this->currentUrl);
    }

    /**
     * Path with a trailing slash, or null for urls on another host.
     */
    private function normalizePath(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if ($host !== null && $host !== parse_url($this->homeUrl, PHP_URL_HOST)) {
            return null;
        }

        return rtrim((string) (parse_url($url, PHP_URL_PATH) ?? ''), '/') . '/';
    }
}
