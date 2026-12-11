<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

interface AncestorResolverInterface
{
    /**
     * Get the ancestors of a post, including the post itself.
     *
     * @param int $postId The post to start from.
     *
     * @return int[] Ids ordered from the top level (0) down to the post itself.
     */
    public function resolve(int $postId): array;
}
