<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularPlace;

use Closure;
use Municipio\PostObject\CallToActionItems\CallToActionItemsResolverInterface;
use Municipio\PostObject\PostObjectInterface;

/**
 * Creates the view data for a related post on a place page.
 */
class RelatedPostItemFactory
{
    private const EXCERPT_WORDS = 10;
    private const IMAGE_WIDTH   = 400;
    private const IMAGE_HEIGHT  = 225;

    /**
     * Constructor.
     *
     * @param Closure $getExcerpt     fn(PostObjectInterface $post, int $nbrOfWords): string
     * @param Closure $getTags        fn(PostObjectInterface $post): array Tag component arguments.
     * @param Closure $getReadingTime fn(PostObjectInterface $post): int|string
     */
    public function __construct(
        private Closure $getExcerpt,
        private Closure $getTags,
        private Closure $getReadingTime,
        private CallToActionItemsResolverInterface $callToActionItemsResolver,
        private string $readMoreLabel
    ) {
    }

    /**
     * Create the view data for a related post.
     *
     * @return array{segment: array, floating: ?array}
     */
    public function create(PostObjectInterface $post): array
    {
        $excerpt     = ($this->getExcerpt)($post, self::EXCERPT_WORDS);
        $tags        = array_values(($this->getTags)($post));
        $readingTime = ($this->getReadingTime)($post);

        return [
            'segment'  => [
                'layout'  => 'card',
                'title'   => $post->getTitle(),
                'content' => $excerpt !== '' ? $excerpt : false,
                'image'   => $post->getImage(self::IMAGE_WIDTH, self::IMAGE_HEIGHT) ?? false,
                'buttons' => [['text' => $this->readMoreLabel, 'href' => $post->getPermalink()]],
                'tags'    => $tags !== [] ? $tags : false,
                'meta'    => $readingTime !== '' && $readingTime !== 0 ? $readingTime : false,
            ],
            'floating' => $this->getFloatingItem($post),
        ];
    }

    /**
     * Get the floating call to action item, if it is complete.
     */
    private function getFloatingItem(PostObjectInterface $post): ?array
    {
        $floating = $this->callToActionItemsResolver->resolve($post)['floating'] ?? null;

        $isComplete = ($floating['icon'] ?? []) !== [] && ($floating['wrapper'] ?? []) !== [];

        return $isComplete ? $floating : null;
    }
}
