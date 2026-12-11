<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\GetPost;

/**
 * Walks up the post tree, continuing through page for post type mappings
 * when a top level post of a mapped post type is reached.
 */
class AncestorResolver implements AncestorResolverInterface
{
    public function __construct(
        private GetPost $wpService,
        private PageForPostTypeIdsInterface $pageForPostTypeIds
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(int $postId): array
    {
        $postTypeToPageId = array_flip($this->pageForPostTypeIds->get());
        $ancestors        = [$postId];
        $visited          = [$postId => true];

        while (($parentId = $this->getParentId($postId, $postTypeToPageId)) > 0 && !isset($visited[$parentId])) {
            $ancestors[]        = $parentId;
            $visited[$parentId] = true;
            $postId             = $parentId;
        }

        return array_merge([0], $ancestors);
    }

    /**
     * Get the parent id of a post (published posts only), falling back to the page mapped to its post type.
     *
     * @param int $postId
     * @param array<string, int|string> $postTypeToPageId
     *
     * @return int
     */
    private function getParentId(int $postId, array $postTypeToPageId): int
    {
        $post = $this->wpService->getPost($postId);

        if (!$post instanceof \WP_Post) {
            return 0;
        }

        if ($post->post_status === 'publish' && (int) $post->post_parent > 0) {
            return (int) $post->post_parent;
        }

        return (int) ($postTypeToPageId[$post->post_type] ?? 0);
    }
}
