<?php

declare(strict_types=1);

namespace ComponentLibrary\Component\AppFooter;

/**
 * Typed input contract for the AppFooter component.
 *
 * Items follow the menu item contract of the Nav component (e.g. menu items from Municipio):
 * ['label' => string, 'href' => string, 'icon' => ['icon' => string] (or a name), 'active' => bool, ...].
 */
final class AppFooterData
{
    public function __construct(
        public array $items = [],
        public bool $iconOnly = false,
        public string $color = 'secondary',
        public string $ariaLabel = 'App navigation',
        public string $componentElement = 'nav',
    ) {}
}
