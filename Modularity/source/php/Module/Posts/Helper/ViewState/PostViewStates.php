<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

use Municipio\PostObject\PostObjectInterface;
use WeakMap;

/**
 * The view states of the posts in a posts module, one per post object.
 */
final class PostViewStates
{
    /** @var WeakMap<PostObjectInterface, PostViewState> */
    private WeakMap $states;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->states = new WeakMap();
    }

    /**
     * Get the view state of a post, or an empty state when it has none.
     */
    public function get(PostObjectInterface $post): PostViewState
    {
        return $this->states[$post] ?? new PostViewState();
    }

    /**
     * Set the view state of a post.
     */
    public function set(PostObjectInterface $post, PostViewState $state): void
    {
        $this->states[$post] = $state;
    }
}
