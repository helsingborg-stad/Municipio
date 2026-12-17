<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\GetTheTitle;
use WpService\Contracts\IsArchive;

/**
 * Resolves the label of the archive breadcrumb item.
 *
 * Prefers the title of the page backing the archive, and falls back to
 * the archive object label otherwise.
 */
class ArchiveLabelResolver
{
    public function __construct(
        private IsArchive&GetTheTitle $wpService
    ) {
    }

    /**
     * @param int $pageId The resolved current page id.
     * @param string $fallbackLabel The archive object label.
     *
     * @return string
     */
    public function resolve(int $pageId, string $fallbackLabel): string
    {
        if (!$this->wpService->isArchive() || $pageId <= 0) {
            return $fallbackLabel;
        }

        $pageTitle = (string) $this->wpService->getTheTitle($pageId);

        return $pageTitle !== '' ? $pageTitle : $fallbackLabel;
    }
}
