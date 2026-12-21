<?php

namespace ComponentLibrary\Component\Inheritboundary;

use ComponentLibrary\Cache\CacheInterface;
use ComponentLibrary\Helper\TagSanitizerInterface;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\TestCase;

class InheritboundaryTest extends TestCase
{
    public function testMarksOnlyTopLevelElementsWithoutAddingAWrapper(): void
    {
        $component = new Inheritboundary([], $this->createMock(CacheInterface::class), $this->createMock(TagSanitizerInterface::class));
        $apply = $component->getData()['applyInheritBoundary'];
        $html = '<!-- comment --><img src="x"><div title="a > b"><span>Text</span></div><p data-inherit-boundary>More</p>';
        $this->assertSame('<!-- comment --><img src="x" data-inherit-boundary><div title="a > b" data-inherit-boundary><span>Text</span></div><p data-inherit-boundary>More</p>', $apply(new HtmlString($html))->toHtml());
    }

    public function testAcceptsTheComponentSlotThatBladePassesAsSlot(): void
    {
        $component = new Inheritboundary(
            [],
            $this->createMock(CacheInterface::class),
            $this->createMock(TagSanitizerInterface::class),
        );
        $apply = $component->getData()['applyInheritBoundary'];
        static::assertSame('<p data-inherit-boundary>Text</p>', $apply(new ComponentSlot('<p>Text</p>'))->toHtml());
    }
}
