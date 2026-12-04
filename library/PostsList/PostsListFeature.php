<?php

namespace Municipio\PostsList;

use WpService\Contracts\AddFilter;

/*
 * Posts List feature class
 */
class PostsListFeature
{
    /**
     * Constructor
     *
     * @param AddFilter $wpService
     */
    public function __construct(private AddFilter $wpService)
    {
    }
    /**
     * Enable the Posts List feature.
     */
    public function enable(): void
    {
        // Register view path for posts list templates
        $this->wpService->addFilter('Municipio/viewPaths', fn($paths) => [...$paths, self::getTemplateDir()]);
    }

    /**
     * Get the template directory path
     *
     * @return string
     */
    public static function getTemplateDir(): string
    {
        return __DIR__ . '/views';
    }

    /**
     * View paths for rendering a posts list on its own (block and REST): the template directory, which
     * the filter Municipio/PostsList/viewPaths can extend, e.g. with views that override single posts.
     *
     * @return string[]
     */
    public static function getViewPaths(): array
    {
        $paths = apply_filters('Municipio/PostsList/viewPaths', [self::getTemplateDir()]);

        return is_array($paths) && $paths !== [] ? array_values($paths) : [self::getTemplateDir()];
    }
}
