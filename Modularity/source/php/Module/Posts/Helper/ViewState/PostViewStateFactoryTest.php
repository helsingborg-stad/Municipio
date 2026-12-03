<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

use ComponentLibrary\Integrations\Image\ImageInterface;
use Modularity\Module\Posts\Helper\DomainChecker;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostViewStateFactoryTest extends TestCase
{
    #[TestDox('gives a post the columns class and does not highlight it')]
    public function testGivesPostColumnsClass()
    {
        $state = $this->createFactory()->create($this->getPost(), 1);

        static::assertSame(['o-grid-6@md'], $state->classList);
        static::assertFalse($state->isHighlighted);
    }

    #[TestDox('highlights a sticky post at full width')]
    public function testHighlightsStickyPostAtFullWidth()
    {
        $state = $this->createFactory(highlightedColumnsClass: 'o-grid-8@md')->createSticky($this->getPost());

        static::assertSame(['o-grid-12@md'], $state->classList);
        static::assertTrue($state->isHighlighted);
    }

    #[TestDox('highlights the first post with the highlighted columns class when highlighting is on')]
    public function testHighlightsFirstPostWhenHighlightingIsOn()
    {
        $factory = $this->createFactory(highlightedColumnsClass: 'o-grid-8@md');

        $first  = $factory->create($this->getPost(), 0);
        $second = $factory->create($this->getPost(), 1);

        static::assertSame(['o-grid-8@md'], $first->classList);
        static::assertTrue($first->isHighlighted);
        static::assertSame(['o-grid-6@md'], $second->classList);
        static::assertFalse($second->isHighlighted);
    }

    #[TestDox('does not highlight the first post when highlighting is off')]
    public function testDoesNotHighlightFirstPostWhenHighlightingIsOff()
    {
        $state = $this->createFactory()->create($this->getPost(), 0);

        static::assertSame(['o-grid-6@md'], $state->classList);
        static::assertFalse($state->isHighlighted);
    }

    #[TestDox('identifies the post in the attribute list and opens links to other domains in a new tab when set to')]
    public function testOpensLinksToOtherDomainsInNewTab()
    {
        $factory = $this->createFactory(openExternalLinksInNewTab: true);

        $external = $factory->create($this->getPost(permalink: 'https://other.example/post'), 0);
        $internal = $factory->create($this->getPost(permalink: 'https://site.example/post'), 0);

        static::assertSame(['data-js-item-id' => 3, 'target' => '_blank'], $external->attributeList);
        static::assertSame(['data-js-item-id' => 3], $internal->attributeList);
    }

    #[TestDox('does not open links in a new tab when not set to')]
    public function testDoesNotOpenLinksInNewTabWhenNotSet()
    {
        $state = $this->createFactory()->create($this->getPost(permalink: 'https://other.example/post'), 0);

        static::assertSame(['data-js-item-id' => 3], $state->attributeList);
    }

    #[TestDox('shows a placeholder only when images are displayed and the post has no image')]
    public function testShowsPlaceholderOnlyWhenImagesDisplayedAndPostHasNone()
    {
        $withImage = $this->getPost(image: $this->createStub(ImageInterface::class));

        static::assertTrue($this->createFactory(displayImage: true)->create($this->getPost(), 0)->hasPlaceholderImage);
        static::assertFalse($this->createFactory(displayImage: true)->create($withImage, 0)->hasPlaceholderImage);
        static::assertFalse($this->createFactory(displayImage: false)->create($this->getPost(), 0)->hasPlaceholderImage);
    }

    private function createFactory(
        bool $displayImage = false,
        ?string $highlightedColumnsClass = null,
        bool $openExternalLinksInNewTab = false
    ): PostViewStateFactory {
        $domainChecker = $this->createStub(DomainChecker::class);
        $domainChecker->method('isSameDomain')->willReturnCallback(
            static fn(string $url) => str_starts_with($url, 'https://site.example/')
        );

        return new PostViewStateFactory(
            $displayImage,
            'o-grid-6@md',
            $highlightedColumnsClass,
            $openExternalLinksInNewTab,
            $domainChecker
        );
    }

    private function getPost(string $permalink = 'https://site.example/post', ?ImageInterface $image = null): PostObjectInterface
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getId')->willReturn(3);
        $post->method('getPermalink')->willReturn($permalink);
        $post->method('getImage')->willReturn($image);

        return $post;
    }
}
