<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use Municipio\Controller\Navigation\Helper\GetPageForPostTypeIds;

/**
 * Page for post type ids, resolved by the shared (cached) Municipio helper.
 */
class PageForPostTypeIds implements PageForPostTypeIdsInterface
{
    /**
     * @inheritDoc
     */
    public function get(): array
    {
        return GetPageForPostTypeIds::getPageForPostTypeIds();
    }
}
