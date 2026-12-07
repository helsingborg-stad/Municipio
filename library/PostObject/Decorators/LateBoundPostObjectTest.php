<?php

declare(strict_types=1);

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class LateBoundPostObjectTest extends TestCase
{
    #[TestDox('delegates to the post object it is created with until it is bound')]
    public function testDelegatesToInitialPostObjectUntilBound(): void
    {
        $postObject = new LateBoundPostObject($this->getPostObject(publishedTime: 100));

        static::assertSame(100, $postObject->getPublishedTime());
    }

    #[TestDox('delegates to the post object it is bound to')]
    public function testDelegatesToBoundPostObject(): void
    {
        $postObject = new LateBoundPostObject($this->getPostObject(publishedTime: 100));

        $postObject->bind($this->getPostObject(publishedTime: 200));

        static::assertSame(200, $postObject->getPublishedTime());
    }

    private function getPostObject(int $publishedTime): PostObjectInterface
    {
        $postObject = $this->createStub(PostObjectInterface::class);
        $postObject->method('getPublishedTime')->willReturn($publishedTime);

        return $postObject;
    }
}
