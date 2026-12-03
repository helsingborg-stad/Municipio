<?php

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\BackwardsCompatibility\LegacyPropertyAccessReporterInterface;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AbstractPostObjectDecoratorTest extends TestCase
{
    #[TestDox('class can be extended and instantiated')]
    public function testClassCanBeInstantiated()
    {
        $this->assertInstanceOf(AbstractPostObjectDecorator::class, $this->getInstance());
    }

    #[TestDox('throws exception for non-existent methods')]
    public function testThrowsExceptionForNonExistentMethods()
    {
        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessage('Method nonExistentMethod does not exist');

        $this->getInstance()->nonExistentMethod();
    }

    /**
     * @mago-expect lint:no-isset
     * @mago-expect lint:no-empty
     */
    #[TestDox('isset() and empty() see the properties of the decorated post object')]
    public function testIssetAndEmptySeePropertiesOfDecoratedPostObject()
    {
        $decorator = $this->getInstance($this->getPostObjectWithProperties(['isSticky' => true]));

        static::assertTrue(isset($decorator->isSticky));
        static::assertFalse(empty($decorator->isSticky));
        static::assertFalse(isset($decorator->missing));
    }

    private function getInstance(?PostObjectInterface $postObject = null): AbstractPostObjectDecorator
    {
        return new class ($postObject ?? $this->getPostObject()) extends AbstractPostObjectDecorator {
            public function __construct(PostObjectInterface $postObject)
            {
                parent::__construct($postObject);
            }
        };
    }

    private function getPostObjectWithProperties(array $properties): PostObjectInterface
    {
        return new BackwardsCompatiblePostObject(
            $this->getPostObject(),
            (object) $properties,
            $this->createStub(LegacyPropertyAccessReporterInterface::class)
        );
    }

    private function getPostObject(): PostObjectInterface|MockObject
    {
        return $this->createMock(PostObjectInterface::class);
    }
}
