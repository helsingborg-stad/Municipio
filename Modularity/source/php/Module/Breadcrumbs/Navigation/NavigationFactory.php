<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\WpService;

/**
 * Wires up the breadcrumb and accessibility item builders.
 */
class NavigationFactory
{
    public function __construct(private WpService $wpService)
    {
    }

    /**
     * Create the breadcrumb items builder.
     *
     * @param string $context Passed to the Municipio/Breadcrumbs/Items filter to identify the caller.
     */
    public function createBreadcrumbItems(string $context = 'modularity'): BreadcrumbItems
    {
        $pageForPostTypeIds = new PageForPostTypeIds();

        return new BreadcrumbItems(
            $this->wpService,
            new HomeItem($this->wpService),
            new ArchiveItem($this->wpService, new ArchiveLabelResolver($this->wpService)),
            new AncestorItems(
                $this->wpService,
                new AncestorResolver($this->wpService, $pageForPostTypeIds),
                $pageForPostTypeIds
            ),
            $context
        );
    }

    /**
     * Create the accessibility items builder.
     */
    public function createAccessibilityItems(): AccessibilityItems
    {
        return new AccessibilityItems($this->wpService);
    }
}
