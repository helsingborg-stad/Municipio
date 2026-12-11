<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\ApplyFilters;
use WpService\Contracts\GetPost;
use WpService\Contracts\GetQueriedObject;
use WpService\Contracts\IsArchive;
use WpService\Contracts\IsFrontPage;
use WpService\Contracts\IsPostTypeArchive;

/**
 * Composes the breadcrumb trail: home, page tree ancestors and post type archive.
 */
class BreadcrumbItems
{
    public function __construct(
        private GetPost&GetQueriedObject&IsFrontPage&IsArchive&IsPostTypeArchive&ApplyFilters $wpService,
        private HomeItem $homeItem,
        private ArchiveItem $archiveItem,
        private AncestorItems $ancestorItems,
        private string $context = 'modularity'
    ) {
    }

    /**
     * Get the breadcrumb items for the given page, filtered.
     *
     * @param int|string|null $pageId The resolved current page id.
     *
     * @return array|null Null when there is nothing to build a trail from.
     */
    public function get($pageId): ?array
    {
        $pageId            = (int) $pageId;
        $isPostTypeArchive = $this->wpService->isPostTypeArchive();

        // Post type archives are described by the queried object and do not need a current post (empty archives have none).
        if (!$this->wpService->getPost() instanceof \WP_Post && !$isPostTypeArchive) {
            return null;
        }

        $queriedObject = $this->wpService->getQueriedObject();
        $items         = $this->homeItem->append([]);
        $archiveItem   = $this->archiveItem->create($queriedObject, $pageId);

        // A post type archive mapped to a page continues the page tree, with the archive as the current (last) item.
        $isMappedPostTypeArchive = $isPostTypeArchive && $pageId > 0;

        if ($archiveItem !== null && !$isMappedPostTypeArchive) {
            $items[]     = $archiveItem;
            $archiveItem = null;
        }

        if (!$this->wpService->isFrontPage() && (!$this->wpService->isArchive() || $isMappedPostTypeArchive)) {
            $items = $this->ancestorItems->append($items, $pageId, $isMappedPostTypeArchive);
        }

        if ($archiveItem !== null) {
            $items[] = $archiveItem;
        }

        return $this->wpService->applyFilters('Municipio/Breadcrumbs/Items', $items, $queriedObject, $this->context);
    }
}
