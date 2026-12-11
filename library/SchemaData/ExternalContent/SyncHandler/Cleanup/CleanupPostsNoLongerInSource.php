<?php

namespace Municipio\SchemaData\ExternalContent\SyncHandler\Cleanup;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use WpService\Contracts\{GetPosts, WpDeletePost};

/**
 * Class CleanupPostsNoLongerInSource
 *
 * Cleanup posts that are no longer in the source.
 */
class CleanupPostsNoLongerInSource
{
    /**
     * Constructor for the CleanupPostsNoLongerInSource class.
     *
     * @param string $postType
     * @param WpDeletePost&GetPosts $wpService
     */
    public function __construct(
        private string $postType,
        private WpDeletePost&GetPosts $wpService
    ) {
    }

    /**
     * Cleanup posts that are no longer in the source.
     *
     * @param BaseType[] $syncedSchemaObjects
     */
    public function cleanup(array $syncedSchemaObjects): void
    {
        $syncedSchemaObjects = EnsureArrayOf::ensureArrayOf($syncedSchemaObjects, BaseType::class);

        if (empty($syncedSchemaObjects)) {
            return;
        }

        $syncedIds = array_map(fn($object) => $object->getProperty('@id'), $syncedSchemaObjects);

        foreach ($this->getPostIdsNotInSource($syncedIds) as $postId) {
            $this->wpService->wpDeletePost($postId, true);
        }
    }

    /**
     * Get ids of posts that are no longer in the source.
     *
     * Includes every post status (e.g. 'future' when the source date is ahead of local time),
     * not only 'publish' which is the get_posts() default.
     *
     * @param string[] $syncedIds
     *
     * @return int[]
     */
    private function getPostIdsNotInSource(array $syncedIds): array
    {
        return $this->wpService->getPosts([
            'meta_key'     => 'originId',
            'meta_value'   => $syncedIds,
            'meta_compare' => 'NOT IN',
            'post_type'    => $this->postType,
            'post_status'  => 'any',
            'fields'       => 'ids',
            'numberposts'  => -1
        ]);
    }
}
