<?php

class HeroTest extends \PHPUnit\Framework\TestCase
{
    public function testIsDefined()
    {
        $this->assertTrue(class_exists(\ComponentLibrary\Component\Hero\Hero::class));
    }

    public function testLinkDerivedFromButtonPreservesTarget()
    {
        $component = new \ComponentLibrary\Component\Hero\Hero(
            $this->getComponentData([
                'buttonArgs' => ['href' => 'https://example.com', 'text' => '', 'target' => '_blank'],
            ]),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $this->assertSame('_blank', $component->getData()['linkArgs']['target']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hasNoContentProvider')]
    public function testHasContentIsFalseIfHasNoContent($meta, $title, $byline, $paragraph)
    {
        $data = $this->getComponentData([
            'meta' => $meta,
            'title' => $title,
            'byline' => $byline,
            'paragraph' => $paragraph,
        ]);
        $component = new \ComponentLibrary\Component\Hero\Hero(
            $data,
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $component->init();
        $data = $component->getData();

        $this->assertFalse($data['hasContent']);
    }

    public static function hasNoContentProvider()
    {
        return [
            ['', '', '', ''],
            [' ', '', '', ''],
            ['', ' ', '', ''],
            ['', '', ' ', ''],
            ['', '', ' ', ' '],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hasContentProvider')]
    public function testHasContentIsTrueIfHasContent($meta, $title, $byline, $paragraph)
    {
        $data = $this->getComponentData([
            'meta' => $meta,
            'title' => $title,
            'byline' => $byline,
            'paragraph' => $paragraph,
        ]);
        $component = new \ComponentLibrary\Component\Hero\Hero(
            $data,
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $component->init();
        $data = $component->getData();

        $this->assertTrue($data['hasContent']);
    }

    public static function hasContentProvider()
    {
        return [
            ['foo', 'foo', 'foo', 'foo'],
            ['foo', '',    '',    ''],
            ['',    'foo', '',    ''],
            ['',    '',    'foo', ''],
            ['',    '',    '',    'foo'],
        ];
    }

    public function testHeroImagesArePrioritizedByDefault()
    {
        $data = $this->getComponentData([]);

        $this->assertSame(
            [
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'sizes' => '100vw',
            ],
            $data['imageAttributeList'],
        );
    }

    public function testContentBackgroundKeepsOverlayAvailableForCssToggle()
    {
        $component = new \ComponentLibrary\Component\Hero\Hero(
            $this->getComponentData([
                'title' => 'Title',
                'contentBackground' => true,
                'image' => 'https://example.com/hero.jpg',
            ]),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $component->init();
        $data = $component->getData();

        $this->assertTrue($data['overlay']);
        $this->assertContains('c-hero--has-content-background-color', $data['classList']);
        $this->assertArrayNotHasKey('contentStyles', $data);
        $this->assertNotContains('c-hero--has-contrast-color', $data['classList']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('backgroundMediaProvider')]
    public function testMediaModifiersAndOverlayRequireMedia($image, $video, $modifier, $hasOverlay)
    {
        $component = new \ComponentLibrary\Component\Hero\Hero(
            $this->getComponentData(['title' => 'Title', 'image' => $image, 'video' => $video]),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $data = $component->getData();
        $this->assertSame($hasOverlay, $data['overlay']);
        foreach (['c-hero--image', 'c-hero--video'] as $candidate) {
            $this->assertSame($candidate === $modifier, in_array($candidate, $data['classList'], true));
        }
        $this->assertSame($hasOverlay, in_array('c-hero--overlay', $data['classList'], true));
    }

    public static function backgroundMediaProvider()
    {
        return [
            'no media' => [false, false, null, false],
            'image' => ['https://example.com/hero.jpg', false, 'c-hero--image', true],
            'video' => [false, 'https://example.com/hero.mp4', 'c-hero--video', true],
            'video with poster image' => ['https://example.com/hero.jpg', 'https://example.com/hero.mp4', 'c-hero--video', true],
        ];
    }

    private function getComponentData(array $data)
    {
        $default = (new \ComponentLibrary\ComponentConfiguration\ComponentDataReflector())->getDefaultArguments(\ComponentLibrary\Component\Hero\HeroData::class);
        return array_merge($default, $data);
    }
}
