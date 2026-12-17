<?php

declare(strict_types=1);

namespace Municipio\PostObject\CallToActionItems;

use Municipio\PostObject\PostObjectInterface;

/**
 * Resolves the call to action items (e.g. the floating icon) for a post.
 */
interface CallToActionItemsResolverInterface
{
    /**
     * Resolve the call to action items for a post.
     *
     * @param PostObjectInterface $postObject
     * @return array Items keyed by placement, e.g. ['floating' => ['wrapper' => [...], 'icon' => [...]]].
     */
    public function resolve(PostObjectInterface $postObject): array;
}
