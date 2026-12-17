<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostViewStatesTest extends TestCase
{
    #[TestDox('returns an empty state for a post without a state')]
    public function testReturnsEmptyStateForPostWithoutState()
    {
        $state = (new PostViewStates())->get($this->createStub(PostObjectInterface::class));

        static::assertEquals(new PostViewState(), $state);
    }

    #[TestDox('returns the state that was set for the post')]
    public function testReturnsStateSetForPost()
    {
        $states = new PostViewStates();
        $post   = $this->createStub(PostObjectInterface::class);
        $state  = new PostViewState(['o-grid-6@md']);

        $states->set($post, $state);

        static::assertSame($state, $states->get($post));
    }

    #[TestDox('keeps the states of different post objects apart')]
    public function testKeepsStatesOfDifferentPostsApart()
    {
        $states = new PostViewStates();
        $first  = $this->createStub(PostObjectInterface::class);
        $second = $this->createStub(PostObjectInterface::class);

        $states->set($first, new PostViewState(['first']));

        static::assertSame([], $states->get($second)->classList);
    }
}
