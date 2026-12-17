<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Closure;
use Municipio\Helper\SiteSwitcher\Contracts\RunInSite;
use Municipio\PostObject\PostObjectInterface;
use WpService\Contracts\GetCurrentBlogId;

/**
 * Runs callables that take a post in the site the post comes from.
 *
 * The site is only switched for posts from another site.
 */
class RunInPostSite
{
    /**
     * Constructor.
     */
    public function __construct(
        private RunInSite $siteSwitcher,
        private GetCurrentBlogId $wpService,
    ) {}

    /**
     * Wrap a callable so that it runs in the site of the post it is given.
     *
     * @param callable $callable fn(PostObjectInterface $post, mixed ...$args): mixed
     */
    public function wrap(callable $callable): Closure
    {
        return function (PostObjectInterface $post, mixed ...$args) use ($callable): mixed {
            if ($post->getBlogId() === $this->wpService->getCurrentBlogId()) {
                return $callable($post, ...$args);
            }

            return $this->siteSwitcher->runInSite($post->getBlogId(), static fn() => $callable($post, ...$args));
        };
    }
}
