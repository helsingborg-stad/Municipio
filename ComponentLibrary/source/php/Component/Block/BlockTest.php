<?php

class BlockTest extends PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('hasContentDataProvider')]
    public function testHasContentReturnsTrueIfHasContent($data)
    {
        $block = new ReflectionClass(\ComponentLibrary\Component\Block\Block::class);
        $hasContentMethod = $block->getMethod('hasContent');

        $block = new \ComponentLibrary\Component\Block\Block(
            $this->getComponentDefaultData(),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $this->assertTrue($hasContentMethod->invokeArgs($block, [$data]));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hasNoContentDataProvider')]
    public function testHasContentReturnsFalseIfHasNoContent($data)
    {
        $block = new ReflectionClass(\ComponentLibrary\Component\Block\Block::class);
        $hasContentMethod = $block->getMethod('hasContent');

        $block = new \ComponentLibrary\Component\Block\Block(
            $this->getComponentDefaultData(),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $this->assertFalse($hasContentMethod->invokeArgs($block, [$data]));
    }

    public static function hasContentDataProvider(): array
    {
        return [
            [['meta' => 'Foo']],
            [['meta' => 123]],
            [['meta' => [1, 2, 3]]],
            [['meta' => (object) [1, 2, 3]]],
        ];
    }

    public static function hasNoContentDataProvider(): array
    {
        return [
            [['meta' => '']],
            [['meta' => true]],
            [['meta' => false]],
            [['meta' => []]],
            [['meta' => ['']]],
            [['meta' => new stdClass()]],
            [['meta' => (object) ['']]],
        ];
    }

    private function getComponentDefaultData()
    {
        return (new \ComponentLibrary\ComponentConfiguration\ComponentDataReflector())->getDefaultArguments(
            \ComponentLibrary\Component\Block\BlockData::class,
        );
    }
}
