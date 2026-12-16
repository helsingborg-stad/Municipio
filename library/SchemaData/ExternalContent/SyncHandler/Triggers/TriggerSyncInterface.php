<?php

namespace Municipio\SchemaData\ExternalContent\SyncHandler\Triggers;

interface TriggerSyncInterface
{
    /**
     * Triggers the import of posts.
     *
     * @param string $postType The post type to sync.
     * @param int|null $postId The post id to sync.
     * @return void
     */
    public function trigger(string $postType, ?int $postId = null): void;
}
