<?php

declare(strict_types=1);

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\PostObjectInterface;

/**
 * Stands in for a post object that is still being decorated.
 *
 * Delegates to the post object it is created with until it is bound to the finished post object,
 * so that resolvers created while a post object is built see the decorators applied after them.
 */
final class LateBoundPostObject extends AbstractPostObjectDecorator
{
    /**
     * Delegate to the finished post object from now on.
     */
    public function bind(PostObjectInterface $postObject): void
    {
        $this->postObject = $postObject;
    }
}
