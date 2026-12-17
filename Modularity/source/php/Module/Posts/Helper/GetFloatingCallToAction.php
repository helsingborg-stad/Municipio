<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Municipio\PostObject\CallToActionItems\CallToActionItemsResolverInterface;
use Municipio\PostObject\PostObjectInterface;

/**
 * Gets the floating call to action item of a post, such as a like button.
 */
class GetFloatingCallToAction
{
    /**
     * Constructor.
     */
    public function __construct(
        private CallToActionItemsResolverInterface $callToActionItemsResolver,
    ) {}

    /**
     * Get the floating item, or null when it has no icon.
     *
     * @return array{wrapper: array, icon: array}|null
     */
    public function __invoke(PostObjectInterface $post): ?array
    {
        $floating = $this->callToActionItemsResolver->resolve($post)['floating'] ?? [];

        if (($floating['icon'] ?? []) === []) {
            return null;
        }

        $floating['wrapper'] ??= [];

        return $floating;
    }
}
