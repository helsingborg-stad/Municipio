<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Municipio\PostObject\CallToActionItems\CallToActionItemsResolverInterface;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class GetFloatingCallToActionTest extends TestCase
{
    #[TestDox('returns the floating call to action item when it has an icon')]
    public function testReturnsFloatingItemWhenItHasIcon()
    {
        $floating = ['wrapper' => ['classList' => ['like']], 'icon' => ['icon' => 'favorite']];

        static::assertSame($floating, $this->createGetter(['floating' => $floating])($this->getPost()));
    }

    #[TestDox('gives the floating call to action item an empty wrapper when it has none')]
    public function testGivesFloatingItemEmptyWrapper()
    {
        $getFloating = $this->createGetter(['floating' => ['icon' => ['icon' => 'favorite']]]);

        static::assertSame(['icon' => ['icon' => 'favorite'], 'wrapper' => []], $getFloating($this->getPost()));
    }

    #[TestDox('returns no floating call to action item when it has no icon')]
    public function testReturnsNoFloatingItemWithoutIcon()
    {
        $getFloating = $this->createGetter(['floating' => ['wrapper' => ['classList' => ['like']]]]);

        static::assertNull($getFloating($this->getPost()));
    }

    #[TestDox('returns no floating call to action item when the post has no call to action items')]
    public function testReturnsNoFloatingItemWithoutItems()
    {
        static::assertNull($this->createGetter([])($this->getPost()));
    }

    private function createGetter(array $items): GetFloatingCallToAction
    {
        $resolver = $this->createStub(CallToActionItemsResolverInterface::class);
        $resolver->method('resolve')->willReturn($items);

        return new GetFloatingCallToAction($resolver);
    }

    private function getPost(): PostObjectInterface
    {
        return $this->createStub(PostObjectInterface::class);
    }
}
