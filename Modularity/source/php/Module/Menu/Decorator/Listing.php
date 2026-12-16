<?php

declare(strict_types=1);

namespace Modularity\Module\Menu\Decorator;

use WpService\Implementations\NativeWpService;

/**
 * Decorates menu listing data with responsive grid classes.
 */
class Listing implements DataDecoratorInterface
{
    private const DEFAULT_VISIBLE_CHILDREN = 3;
    private const MIN_VISIBLE_CHILDREN = 2;
    private const MAX_VISIBLE_CHILDREN = 5;

    private static $index = 0;

    public function __construct(
        private array $fields,
        private NativeWpService|null $wpService
    ) {
        self::$index++;
    }

    /**
     * Add responsive column classes based on the number of menu items.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function decorate(array $data): array
    {
        $data['spaced'] = !empty($this->fields['mod_menu_spaced']);
        $data['wrapped'] = !empty($this->fields['mod_menu_wrapped']);

        $data['wrapperClasses'] = $this->getWrapperClasses($data);
        $data['slider'] = $this->getSliderSettings($data);
        $data['classList'] = $data['classList'] ?? [];
        $data['classList'][] = 'mod-menu__listing';

        $data['menu'] = $this->structureMenu($data['menu'] ?? []);

        if ($data['wrapped'] && !$data['spaced']) {
            $data['classList'][] = 'mod-menu__listing--wrapped';
        }

        if ($data['spaced']) {
            $data['classList'][] = 'mod-menu__listing--spaced';
        }

        $data['lang'] = [
            'showAll' => $this->wpService?->__('Show all', 'municipio'),
            'hide' => $this->wpService?->__('Hide', 'municipio'),
        ];
        $data['menuIndex'] = self::$index;

        return $data;
    }

    private function getWrapperClasses(array $data): array
    {
        $classes = ['mod-menu__wrapper'];

        if ($data['wrapped'] && !$data['spaced']) {
            $classes[] = 'u-shadow--1';
        }

        return $classes;
    }

    /**
     * Settings for the slider that shows the items on small screens and as a grid on larger ones.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function getSliderSettings(array $data): array
    {
        $amountOfItems = !empty($data['menu']['items']) ? count($data['menu']['items']) : 0;

        return [
            'narrowOnly' => true,
            'autoSlide' => false,
            'repeatSlide' => false,
            'peekSlides' => true,
            'shadow' => false,
            'showNavigation' => false,
            'navigationHover' => false,
            'compactNavigation' => false,
            'slidesPerPage' => $this->getLargeBreakpointColumns($amountOfItems, $data['spaced'] ? 3 : 4),
        ];
    }

    private function structureMenu(array $menu): array
    {
        $visibleChildren = $this->getVisibleChildrenCount();

        foreach ($menu['items'] as &$item) {
            if (!empty($item['label'])) {
                [$item['label'], $item['lastWord']] = $this->splitLabel($item);
            }

            if (!empty($item['children'])) {
                foreach($item['children'] as &$child) {
                    if (!empty($child['label'])) {
                        [$child['label'], $child['lastWord']] = $this->splitLabel($child);
                    }
                }
                unset($child);
            }

            $children = $item['children'] ?? [];
            $item['visibleChildren'] = array_slice($children, 0, $visibleChildren);
            $item['hiddenChildren'] = array_slice($children, $visibleChildren);
            $item['hasHiddenChildren'] = !empty($item['hiddenChildren']);
        }
        unset($item);

        return $menu;
    }

    /**
     * Number of sub items to show under each heading before the rest are hidden.
     */
    private function getVisibleChildrenCount(): int
    {
        $value = $this->fields['mod_menu_visible_children'] ?? null;

        if (!is_numeric($value)) {
            return self::DEFAULT_VISIBLE_CHILDREN;
        }

        return max(self::MIN_VISIBLE_CHILDREN, min(self::MAX_VISIBLE_CHILDREN, (int) $value));
    }

    private function splitLabel(array $item): array
    {
        $words = explode(' ', $item['label']);
        $lastWord = array_pop($words);
        $firstPart = implode(' ', $words);

        return [$firstPart, $lastWord];
    }

    /**
     * Get the most suitable number of columns for the large breakpoint.
     *
     * Prefer a 3-column layout for item counts that divide evenly by 3,
     * then fall back to the configured maximum number of columns.
     *
     * @param int $amountOfItems Number of menu items in the listing.
     * @param int $maxColumns Maximum number of columns allowed at the large breakpoint.
     *
     * @return int
     */
    private function getLargeBreakpointColumns(int $amountOfItems, int $maxColumns = 4): int
    {
        if ($amountOfItems <= $maxColumns) {
            return max(1, $amountOfItems);
        }

        if ($maxColumns >= 3 && $amountOfItems % 3 === 0 && $amountOfItems % 4 !== 0) {
            return 3;
        }

        return $maxColumns;
    }
}
