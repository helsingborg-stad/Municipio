<?php

namespace Municipio\PostsList\Config\GetPostsConfig;

use WP_Term;

interface GetPostsConfigInterface
{
    /**
     * Get post type(s) for the posts list
     *
     * @return string[] Array of post type slugs
     */
    public function getPostTypes(): array;

    /**
     * Get number of posts per page
     *
     * @return int
     */
    public function getPostsPerPage(): int;

    /**
     * Get current page number
     *
     * @return int
     */
    public function getPage(): int;

    /**
     * Check if pagination is enabled
     *
     * @return bool
     */
    public function paginationEnabled(): bool;

    /**
     * Check if a link to the post type archive should be shown
     *
     * @return bool
     */
    public function archiveLinkEnabled(): bool;

    /**
     * Check if facetting is enabled
     *
     * @return bool
     */
    public function isFacettingTaxonomyQueryEnabled(): bool;

    /**
     * Get search query
     *
     * @return string|null
     */
    public function getSearch(): null|string;

    /**
     * Get order by value
     *
     * @return string
     */
    public function getOrderBy(): string;

    /**
     * Get order value
     *
     * @return OrderDirection
     */
    public function getOrder(): OrderDirection;

    /**
     * Get date from filter value
     *
     * @return string|null
     */
    public function getDateFrom(): null|string;

    /**
     * Get date to filter value
     *
     * @return string|null
     */
    public function getDateTo(): null|string;

    /**
     * Get date source filter value
     *
     * @return string|null
     */
    public function getDateSource(): string;

    /**
     * Get terms for filtering
     *
     * @return WP_Term[]
     */
    public function getTerms(): array;

    /**
     * Get included post IDs
     *
     * @return int[]
     */
    public function getIncludedPostIds(): array;
}
