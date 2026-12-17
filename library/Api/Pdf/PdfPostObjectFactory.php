<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use AcfService\Contracts\GetField;
use Closure;
use Municipio\PostObject\Decorators\PostObjectWithImageVisibility;
use Municipio\PostObject\PostObjectInterface;
use WP_Post;

/**
 * Creates the post objects rendered in PDFs.
 *
 * The featured image is only included when the post is set to show it on its single page.
 */
class PdfPostObjectFactory
{
    /**
     * Constructor.
     *
     * @param Closure $convertWpPostToPostObject fn(WP_Post $post): PostObjectInterface
     */
    public function __construct(
        private GetField $acfService,
        private Closure $convertWpPostToPostObject
    ) {
    }

    /**
     * Create the post object for a post.
     */
    public function create(WP_Post $post): PostObjectInterface
    {
        $postObject = ($this->convertWpPostToPostObject)($post);

        return new PostObjectWithImageVisibility($postObject, $this->shouldShowFeaturedImage($postObject));
    }

    /**
     * Whether the post is set to show its featured image.
     */
    private function shouldShowFeaturedImage(PostObjectInterface $postObject): bool
    {
        return (bool) $this->acfService->getField('post_single_show_featured_image', $postObject->getId());
    }
}
