<?php

namespace Modularity\Module\Breadcrumbs;

use Municipio\Controller\Navigation\Helper\GetPageForPostTypeIds;
use Municipio\Helper\WP;

/**
 * Builds breadcrumb and accessibility items for the Breadcrumbs module.
 */
class BreadcrumbNavigation
{
    /**
     * @param string $context Passed to the Municipio/Breadcrumbs/Items filter to identify the caller.
     */
    public function __construct(private string $context = 'modularity')
    {
    }

    /**
     * Get items for the accessibility menu.
     *
     * @return array
     */
    public function getAccessibilityItems()
    {
        $items = [];
        if (is_single() || is_page()) {
            $items['print'] = array(
                'icon'   => 'print',
                'href'   => '#',
                'script' => 'window.print();return false;',
                'text'   => __('Print', 'municipio'),
                'label'  => __('Print this page', 'municipio')
            );
        }

        $items = apply_filters_deprecated('accessibility_items', [$items], '3.0.0', 'Municipio/Accessibility/Items');

        return apply_filters('Municipio/Accessibility/Items', $items);
    }

    /**
     * Get breadcrumb items for the given page.
     *
     * @param int|string|null $pageId The resolved current page id.
     *
     * @return array|null
     */
    public function getBreadcrumbItems($pageId)
    {
        global $post;

        // Post type archives are described by the queried object and do not need a current post (empty archives have none).
        if (!is_a($post, 'WP_Post') && !is_post_type_archive()) {
            return;
        }

        //Define data storage
        $pageData = [];

        //Homepage
        $pageData[get_option('page_on_front')] = array(
            'label'   => __("Home"),
            'href'    => get_home_url(),
            'current' => is_front_page() ? true : false,
            'icon'    => 'home'
        );

        $queriedObj         = get_queried_object();
        $archiveLink        = get_post_type_archive_link(get_post_type($queriedObj));
        $pageForPostTypeIds = array_flip(GetPageForPostTypeIds::getPageForPostTypeIds());

        // A post type archive mapped to a page continues the page tree, with the archive as the current (last) item.
        $isMappedPostTypeArchive = is_post_type_archive() && (int) $pageId > 0;
        $archiveItem             = null;

        if ($archiveLink) {
            $label = get_post_type_object(get_post_type($queriedObj))->label ?? __("Untitled page", 'municipio');

            if (is_archive()) {
                $label = $this->resolveArchiveBreadcrumbLabel(
                    (int) $pageId,
                    $queriedObj->label ?? __("Untitled page", 'municipio')
                );
            }

            $archiveItem = [
                'label'   => $label,
                'href'    => $archiveLink,
                'current' => false,
                'icon'    => 'chevron_right',
            ];

            if (!$isMappedPostTypeArchive) {
                array_push($pageData, $archiveItem);
                $archiveItem = null;
            }
        }

        if (!is_front_page() && (!is_archive() || $isMappedPostTypeArchive)) {
            $ancestors = array_reverse($this->getAncestors((int) $pageId));
            array_pop($ancestors);

            //The archive item represents the mapped page itself
            if ($isMappedPostTypeArchive) {
                $ancestors = array_diff($ancestors, [(int) $pageId]);
            }

            foreach ($ancestors as $id) {
                if (!in_array($id, $pageForPostTypeIds)) {
                    $title                    = WP::getTheTitle($id);
                    $pageData[$id]['label']   = $title ? $title : __("Untitled page", 'municipio');
                    $pageData[$id]['href']    = WP::getPermalink($id);
                    $pageData[$id]['current'] = false;
                    $pageData[$id]['icon']    = 'chevron_right';
                }
            }
        }

        if ($archiveItem !== null) {
            array_push($pageData, $archiveItem);
        }

        return apply_filters('Municipio/Breadcrumbs/Items', $pageData, $queriedObj, $this->context);
    }

    /**
     * Resolve the breadcrumb label for archive pages.
     *
     * Prefer the resolved current page title when the archive is backed by a
     * dedicated page, and fall back to the archive object label otherwise.
     *
     * @param int $pageId The resolved current page ID.
     * @param string $fallbackLabel The fallback archive label.
     *
     * @return string
     */
    protected function resolveArchiveBreadcrumbLabel(int $pageId, string $fallbackLabel): string
    {
        if (!$this->isArchiveContext() || $pageId <= 0) {
            return $fallbackLabel;
        }

        $pageTitle = $this->getPageTitle($pageId);

        return is_string($pageTitle) && $pageTitle !== '' ? $pageTitle : $fallbackLabel;
    }

    /**
     * Determine if the current request is an archive context.
     *
     * @return bool
     */
    protected function isArchiveContext(): bool
    {
        return WP::isArchive();
    }

    /**
     * Get a page title for breadcrumb label resolution.
     *
     * @param int $pageId The page ID.
     *
     * @return string
     */
    protected function getPageTitle(int $pageId): string
    {
        return (string) WP::getTheTitle($pageId);
    }

    /**
     * Walk up the post tree from the given post, continuing through
     * page-for-post-type mappings. Includes 0 as the top level.
     *
     * @param int $postId The post id to start from.
     *
     * @return array Flat array of ancestor ids, starting with 0 and the given post.
     */
    private function getAncestors(int $postId): array
    {
        global $wpdb;

        $ancestorStack  = [$postId];
        $fetchAncestors = true;

        while ($fetchAncestors) {
            $ancestorID = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT post_parent FROM {$wpdb->posts} WHERE ID = %d AND post_status = 'publish' LIMIT 1",
                    $postId
                )
            );

            //About to end, is there a linked page for post type?
            if ($ancestorID == 0) {
                $currentPostType    = get_post_type($postId);
                $pageForPostTypeIds = array_flip(GetPageForPostTypeIds::getPageForPostTypeIds());

                if ($currentPostType && array_key_exists($currentPostType, $pageForPostTypeIds)) {
                    $ancestorID = $pageForPostTypeIds[$currentPostType];
                }

                if ($ancestorID == 0) {
                    $fetchAncestors = false;
                }
            }

            if ($fetchAncestors !== false) {
                //Add to stack (with duplicate prevention)
                if (!in_array($ancestorID, $ancestorStack)) {
                    $ancestorStack[] = (int) $ancestorID;
                }

                $postId = $ancestorID;
            }
        }

        return array_merge([0], $ancestorStack);
    }
}
