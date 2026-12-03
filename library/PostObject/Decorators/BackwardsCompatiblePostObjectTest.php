<?php

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\BackwardsCompatibility\LegacyPropertyAccessReporterInterface;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BackwardsCompatiblePostObjectTest extends TestCase
{
    #[TestDox('returns legacy property values')]
    public function testReturnsLegacyPropertyValues()
    {
        $result = $this->createDecorator(legacyPost: (object) ['title' => 'TestTitle']);

        $this->assertEquals('TestTitle', $result->title);
    }

    #[TestDox('does not expose legacy properties as public properties')]
    public function testDoesNotExposeLegacyPropertiesAsPublicProperties()
    {
        $result = $this->createDecorator(legacyPost: (object) ['title' => 'TestTitle']);

        $this->assertArrayNotHasKey('title', get_object_vars($result));
    }

    #[TestDox('reports reads of legacy properties')]
    public function testReportsReadsOfLegacyProperties()
    {
        $reporter = $this->createMock(LegacyPropertyAccessReporterInterface::class);
        $reporter->expects($this->once())->method('report')->with('readingTime');

        $result = $this->createDecorator(legacyPost: (object) ['readingTime' => 3], reporter: $reporter);

        $result->readingTime;
    }

    #[TestDox('forwards reads of unknown properties to the post object without reporting')]
    public function testForwardsReadsOfUnknownPropertiesWithoutReporting()
    {
        $postObject = $this->getPostObject();
        $postObject->expects($this->once())->method('__get')->with('unknown')->willReturn('fromPostObject');
        $reporter = $this->createMock(LegacyPropertyAccessReporterInterface::class);
        $reporter->expects($this->never())->method('report');

        $result = $this->createDecorator(postObject: $postObject, reporter: $reporter);

        $this->assertEquals('fromPostObject', $result->unknown);
    }

    #[TestDox('isset() is true for legacy properties and false for missing ones')]
    public function testIssetReflectsLegacyProperties()
    {
        $result = $this->createDecorator(legacyPost: (object) ['title' => 'TestTitle', 'empty' => null]);

        $this->assertTrue(isset($result->title));
        $this->assertFalse(isset($result->empty));
        $this->assertFalse(isset($result->missing));
    }

    #[TestDox('isset() does not report legacy access')]
    public function testIssetDoesNotReport()
    {
        $reporter = $this->createMock(LegacyPropertyAccessReporterInterface::class);
        $reporter->expects($this->never())->method('report');

        $result = $this->createDecorator(legacyPost: (object) ['title' => 'TestTitle'], reporter: $reporter);

        isset($result->title);
    }

    #[TestDox('returns values assigned at runtime without reporting them')]
    public function testReturnsAssignedValuesWithoutReporting()
    {
        $reporter = $this->createMock(LegacyPropertyAccessReporterInterface::class);
        $reporter->expects($this->never())->method('report');

        $result = $this->createDecorator(legacyPost: (object) ['excerptShort' => 'legacy'], reporter: $reporter);
        $result->excerptShort = 'assigned';
        $result->classList    = ['a-class'];

        $this->assertEquals('assigned', $result->excerptShort);
        $this->assertEquals(['a-class'], $result->classList);
        $this->assertTrue(isset($result->classList));
    }

    #[TestDox('serializes to JSON with legacy and assigned properties')]
    public function testSerializesToJsonWithLegacyAndAssignedProperties()
    {
        $result            = $this->createDecorator(legacyPost: (object) ['title' => 'TestTitle', 'id' => 1]);
        $result->classList = ['a-class'];

        $this->assertJsonStringEqualsJsonString(
            '{"title":"TestTitle","id":1,"classList":["a-class"]}',
            json_encode($result)
        );
    }

    #[TestDox('forwards interface methods to the post object')]
    public function testForwardsGetIdToPostObject()
    {
        $postObject = $this->getPostObject();
        $postObject->expects($this->once())->method('getId')->willReturn(123);

        $result = $this->createDecorator(postObject: $postObject);

        $this->assertEquals(123, $result->getId());
    }

    #[TestDox('delegates method calls to underlying post object')]
    public function testDelegatesMethodCallsToUnderlyingPostObject()
    {
        $postObject = $this->getPostObject();
        $postObject->method('getContentHeadings')->willReturn(['heading1', 'heading2']);

        $result = $this->createDecorator(postObject: $postObject);

        $this->assertEquals(['heading1', 'heading2'], $result->getContentHeadings());
    }

    private function createDecorator(
        ?PostObjectInterface $postObject = null,
        object $legacyPost = new \stdClass(),
        ?LegacyPropertyAccessReporterInterface $reporter = null
    ): BackwardsCompatiblePostObject {
        return new BackwardsCompatiblePostObject(
            $postObject ?? $this->getPostObject(),
            $legacyPost,
            $reporter ?? $this->createStub(LegacyPropertyAccessReporterInterface::class)
        );
    }

    private function getPostObject(): PostObjectInterface|MockObject
    {
        return $this->createMock(PostObjectInterface::class);
    }
}
