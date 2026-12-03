<?php

declare(strict_types=1);

namespace Municipio\PostObject\CallToActionItems;

use Municipio\PostObject\PostObjectInterface;
use WpService\Contracts\ApplyFilters;
use WpService\Contracts\GetPost;

/**
 * Resolves call to action items through the filter that legacy post objects use.
 *
 * Filter callbacks receive the WP_Post (as before) and the post object as a third argument.
 */
class CallToActionItemsResolver implements CallToActionItemsResolverInterface
{
    public const FILTER_NAME = 'Municipio/Helper/Post/CallToActionItems';

    /**
     * Constructor.
     */
    public function __construct(private ApplyFilters&GetPost $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function resolve(PostObjectInterface $postObject): array
    {
        $wpPost = $this->wpService->getPost($postObject->getId());

        if (!$wpPost instanceof \WP_Post) {
            return [];
        }

        $items = $this->wpService->applyFilters(self::FILTER_NAME, [], $wpPost, $postObject);

        return is_array($items) ? $items : [];
    }
}
