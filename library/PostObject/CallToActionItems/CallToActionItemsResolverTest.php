<?php

namespace Municipio\PostObject\CallToActionItems;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WpService\Implementations\FakeWpService;

class CallToActionItemsResolverTest extends TestCase
{
    #[TestDox('returns the call to action items from the legacy filter')]
    public function testReturnsItemsFromLegacyFilter()
    {
        $items     = ['floating' => ['icon' => ['icon' => 'favorite']]];
        $wpService = $this->getWpService(filterResult: $items);

        $result = (new CallToActionItemsResolver($wpService))->resolve($this->getPostObject());

        $this->assertEquals($items, $result);
        $this->assertEquals(CallToActionItemsResolver::FILTER_NAME, $wpService->methodCalls['applyFilters'][0][0]);
    }

    #[TestDox('passes an empty array, the WP_Post and the post object to the filter')]
    public function testPassesWpPostAndPostObjectToFilter()
    {
        $wpService  = $this->getWpService();
        $postObject = $this->getPostObject(id: 7);

        (new CallToActionItemsResolver($wpService))->resolve($postObject);

        [, $value, $wpPost, $passedPostObject] = $wpService->methodCalls['applyFilters'][0];
        $this->assertSame([], $value);
        $this->assertInstanceOf(WP_Post::class, $wpPost);
        $this->assertSame($postObject, $passedPostObject);
        $this->assertEquals([7], $wpService->methodCalls['getPost'][0]);
    }

    #[TestDox('returns an empty array without filtering when the WP_Post cannot be found')]
    public function testReturnsEmptyArrayWhenWpPostIsMissing()
    {
        $wpService = $this->getWpService(wpPost: null);

        $result = (new CallToActionItemsResolver($wpService))->resolve($this->getPostObject());

        $this->assertSame([], $result);
        $this->assertArrayNotHasKey('applyFilters', $wpService->methodCalls);
    }

    #[TestDox('returns an empty array when the filter returns something other than an array')]
    public function testReturnsEmptyArrayWhenFilterResultIsNotAnArray()
    {
        $wpService = $this->getWpService(filterResult: 'not-an-array');

        $this->assertSame([], (new CallToActionItemsResolver($wpService))->resolve($this->getPostObject()));
    }

    private function getWpService(mixed $filterResult = [], ?WP_Post $wpPost = new WP_Post([])): FakeWpService
    {
        return new FakeWpService([
            'getPost'      => fn() => $wpPost,
            'applyFilters' => fn() => $filterResult,
        ]);
    }

    private function getPostObject(int $id = 1): PostObjectInterface
    {
        $postObject = $this->createStub(PostObjectInterface::class);
        $postObject->method('getId')->willReturn($id);

        return $postObject;
    }
}
