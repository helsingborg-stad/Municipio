<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostViewStateTest extends TestCase
{
    #[TestDox('is empty and not highlighted by default')]
    public function testIsEmptyByDefault()
    {
        $state = new PostViewState();

        static::assertSame([], $state->classList);
        static::assertSame([], $state->attributeList);
        static::assertFalse($state->isHighlighted);
        static::assertFalse($state->hasPlaceholderImage);
    }

    #[TestDox('withClass() returns a copy with the class added last')]
    public function testWithClassReturnsCopyWithClassAdded()
    {
        $state = new PostViewState(['o-grid-6@md'], ['data-js-item-id' => 1], true, true);

        $withClass = $state->withClass('u-display--none');

        static::assertSame(['o-grid-6@md', 'u-display--none'], $withClass->classList);
        static::assertSame(['data-js-item-id' => 1], $withClass->attributeList);
        static::assertTrue($withClass->isHighlighted);
        static::assertTrue($withClass->hasPlaceholderImage);
        static::assertSame(['o-grid-6@md'], $state->classList);
    }
}
