<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\__;
use WpService\Contracts\GetPermalink;
use WpService\Contracts\GetPostStatus;
use WpService\Contracts\GetTheTitle;

/**
 * Builds breadcrumb items for the page tree ancestors of the current page.
 */
class AncestorItems
{
    public function __construct(
        private GetTheTitle&GetPermalink&GetPostStatus&__ $wpService,
        private AncestorResolverInterface $ancestorResolver,
        private PageForPostTypeIdsInterface $pageForPostTypeIds
    ) {
    }

    /**
     * Append the ancestor items to the breadcrumb items.
     *
     * @param array $items The breadcrumb items so far.
     * @param int $pageId The resolved current page id.
     * @param bool $excludeCurrentPage Leave out the current page (it is represented by another item).
     *
     * @return array
     */
    public function append(array $items, int $pageId, bool $excludeCurrentPage = false): array
    {
        // Top level (0) down to the current page, minus the top level.
        $ancestors = array_slice($this->ancestorResolver->resolve($pageId), 1);

        if ($excludeCurrentPage) {
            $ancestors = array_diff($ancestors, [$pageId]);
        }

        $pageForPostTypeIds = array_keys($this->pageForPostTypeIds->get());

        foreach ($ancestors as $id) {
            if (in_array($id, $pageForPostTypeIds)) {
                continue;
            }

            $title = $this->wpService->getTheTitle($id);

            $items[$id] = [
                'label'   => $title ?: $this->wpService->__('Untitled page', 'municipio'),
                'href'    => $this->getPermalink($id),
                'current' => false,
                'icon'    => 'chevron_right',
            ];
        }

        return $items;
    }

    /**
     * Get the permalink of a published post.
     *
     * @param int $id
     *
     * @return string|null
     */
    private function getPermalink(int $id): ?string
    {
        if ($this->wpService->getPostStatus($id) !== 'publish') {
            return null;
        }

        return $this->wpService->getPermalink($id) ?: null;
    }
}
