<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\__;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\ApplyFiltersDeprecated;
use WpService\Contracts\IsPage;
use WpService\Contracts\IsSingle;

/**
 * Builds the items for the accessibility menu (print etc).
 */
class AccessibilityItems
{
    public function __construct(
        private IsSingle&IsPage&__&ApplyFilters&ApplyFiltersDeprecated $wpService
    ) {
    }

    /**
     * Get the accessibility items, filtered.
     *
     * @return array
     */
    public function get(): array
    {
        $items = [];

        if ($this->wpService->isSingle() || $this->wpService->isPage()) {
            $items['print'] = [
                'icon'   => 'print',
                'href'   => '#',
                'script' => 'window.print();return false;',
                'text'   => $this->wpService->__('Print', 'municipio'),
                'label'  => $this->wpService->__('Print this page', 'municipio'),
            ];
        }

        $items = $this->wpService->applyFiltersDeprecated('accessibility_items', [$items], '3.0.0', 'Municipio/Accessibility/Items');

        return (array) $this->wpService->applyFilters('Municipio/Accessibility/Items', $items);
    }
}
