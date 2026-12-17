<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularPlace;

use Municipio\PostObject\CallToActionItems\CallToActionItemsResolverInterface;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class RelatedPostItemFactoryTest extends TestCase
{
    #[TestDox('creates card segment arguments from the post object')]
    public function testCreatesCardSegmentArguments()
    {
        $post = $this->getPostObject(title: 'Title', permalink: 'https://example.com/post');

        $segment = $this->createFactory()->create($post)['segment'];

        static::assertSame('card', $segment['layout']);
        static::assertSame('Title', $segment['title']);
        static::assertSame([['text' => 'Read more', 'href' => 'https://example.com/post']], $segment['buttons']);
    }

    #[TestDox('uses the excerpt trimmed to ten words as content')]
    public function testUsesExcerptTrimmedToTenWords()
    {
        $post       = $this->getPostObject();
        $getExcerpt = static function (PostObjectInterface $passedPost, int $nbrOfWords) use ($post) {
            static::assertSame($post, $passedPost);
            return "excerpt with {$nbrOfWords} words";
        };

        $segment = $this->createFactory(getExcerpt: $getExcerpt)->create($post)['segment'];

        static::assertSame('excerpt with 10 words', $segment['content']);
    }

    #[TestDox('uses a 400x225 image')]
    public function testUses400x225Image()
    {
        $post = $this->createMock(PostObjectInterface::class);
        $post->expects($this->once())->method('getImage')->with(400, 225)->willReturn(null);

        $this->createFactory()->create($post);
    }

    #[TestDox('uses the tags as a list and the reading time as meta')]
    public function testUsesTagsAndReadingTime()
    {
        $tags = [3 => ['label' => 'Tag', 'slug' => 'tag', 'taxonomy' => 'category', 'color' => null]];

        $segment = $this->createFactory(
            getTags: static fn() => $tags,
            getReadingTime: static fn() => '2 minutes'
        )->create($this->getPostObject())['segment'];

        static::assertSame([$tags[3]], $segment['tags']);
        static::assertSame('2 minutes', $segment['meta']);
    }

    #[TestDox('sets content, image, tags and meta to false when they are empty')]
    public function testSetsEmptyValuesToFalse()
    {
        $segment = $this->createFactory()->create($this->getPostObject())['segment'];

        static::assertFalse($segment['content']);
        static::assertFalse($segment['image']);
        static::assertFalse($segment['tags']);
        static::assertFalse($segment['meta']);
    }

    #[TestDox('includes the floating call to action item when it has an icon and a wrapper')]
    public function testIncludesFloatingCallToActionItem()
    {
        $floating = ['wrapper' => ['attributeList' => []], 'icon' => ['icon' => 'favorite']];

        $item = $this->createFactory(callToActionItems: ['floating' => $floating])->create($this->getPostObject());

        static::assertSame($floating, $item['floating']);
    }

    #[TestDox('sets floating to null when the call to action item lacks an icon or a wrapper')]
    public function testSetsFloatingToNullWhenIncomplete()
    {
        $item = $this->createFactory(callToActionItems: ['floating' => ['icon' => ['icon' => 'favorite']]])
            ->create($this->getPostObject());

        static::assertNull($item['floating']);
    }

    private function createFactory(
        ?\Closure $getExcerpt = null,
        ?\Closure $getTags = null,
        ?\Closure $getReadingTime = null,
        array $callToActionItems = []
    ): RelatedPostItemFactory {
        $callToActionItemsResolver = $this->createStub(CallToActionItemsResolverInterface::class);
        $callToActionItemsResolver->method('resolve')->willReturn($callToActionItems);

        return new RelatedPostItemFactory(
            $getExcerpt ?? static fn() => '',
            $getTags ?? static fn() => [],
            $getReadingTime ?? static fn() => '',
            $callToActionItemsResolver,
            'Read more'
        );
    }

    private function getPostObject(string $title = '', string $permalink = ''): PostObjectInterface
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getTitle')->willReturn($title);
        $post->method('getPermalink')->willReturn($permalink);

        return $post;
    }
}
