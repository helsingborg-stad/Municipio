<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Closure;
use Municipio\PostObject\PostObjectInterface;

/**
 * Gets the tags of posts that can come from different sites.
 *
 * Each site gets its own tags callable, created for the posts of that site only.
 */
class GetTagsPerSite
{
    /** @var array<int, callable> */
    private array $getTagsBySite = [];

    /**
     * Constructor.
     *
     * @param PostObjectInterface[] $posts
     * @param Closure $createGetTags fn(PostObjectInterface[] $sitePosts): callable
     */
    public function __construct(
        private array $posts,
        private Closure $createGetTags,
    ) {}

    /**
     * Get the tags of a post.
     */
    public function __invoke(PostObjectInterface $post): array
    {
        return ($this->getTagsOfSite($post->getBlogId()))($post);
    }

    /**
     * Get the tags callable of a site.
     */
    private function getTagsOfSite(int $siteId): callable
    {
        return $this->getTagsBySite[$siteId] ??= ($this->createGetTags)(array_values(array_filter(
            $this->posts,
            static fn(PostObjectInterface $post): bool => $post->getBlogId() === $siteId,
        )));
    }
}
