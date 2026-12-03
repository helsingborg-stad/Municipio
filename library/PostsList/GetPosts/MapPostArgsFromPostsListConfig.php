<?php

namespace Municipio\PostsList\GetPosts;

use Municipio\PostsList\Config\AppearanceConfig\AppearanceConfigInterface;
use Municipio\PostsList\Config\FilterConfig\FilterConfigInterface;
use Municipio\PostsList\Config\GetPostsConfig\GetPostsConfigInterface;

/**
 * Map to posts args from posts list config
 */
class MapPostArgsFromPostsListConfig
{
    /**
     * Constructor
     *
     * @param GetPostsConfigInterface $config
     * @param GetPosts $innerGetPosts
     */
    public function __construct(
        private GetPostsConfigInterface $config,
        private FilterConfigInterface $filterConfig,
        private AppearanceConfigInterface $appearanceConfig,
        private ?string $eventExpiration = null,
    ) {}

    /**
     * Get posts args
     *
     * @return array
     */
    public function getPostsArgs(): array
    {
        $args = [];
        $appliers = [
            new PostsListConfigToGetPostsArgs\ApplyDate(),
            new PostsListConfigToGetPostsArgs\ApplyOrder($this->appearanceConfig),
            new PostsListConfigToGetPostsArgs\ApplyPage(),
            new PostsListConfigToGetPostsArgs\ApplyPostsPerPage(),
            new PostsListConfigToGetPostsArgs\ApplyPostType(),
            new PostsListConfigToGetPostsArgs\ApplySearch(),
            new PostsListConfigToGetPostsArgs\ApplyTaxQuery($this->filterConfig->getTaxonomiesEnabledForFiltering()),
            new PostsListConfigToGetPostsArgs\ApplyIncludedPostIds(),
        ];

        foreach ($appliers as $applier) {
            $args = array_merge($args, $applier->apply($this->config, $args));
        }

        if ($this->eventExpiration !== null) {
            $args['meta_query'] = (new \Municipio\Content\PostFilters\EventStartDateMetaQueryConstraint())
                ->apply($args['meta_query'] ?? [], $this->eventExpiration);
        }

        return $args;
    }
}
