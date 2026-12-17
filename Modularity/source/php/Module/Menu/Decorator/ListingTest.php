<?php

declare(strict_types=1);

namespace Modularity\Module\Menu\Decorator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ListingTest extends TestCase
{
    #[DataProvider('provideWrapperClasses')]
    public function testDecorateBuildsSmarterLargeBreakpointColumnClasses(
        int $amountOfItems,
        string $expectedMediumBreakpointClass,
        string $expectedLargeBreakpointClass
    ): void
    {
        $listing = new Listing([], null);

        $result = $listing->decorate([
            'menu' => [
                'items' => array_fill(0, $amountOfItems, ['id' => 1]),
            ],
        ]);

        $this->assertSame([
            'o-layout-grid--cols-1',
            $expectedMediumBreakpointClass,
            $expectedLargeBreakpointClass,
        ], $result['wrapperClasses']);
    }

    public static function provideWrapperClasses(): array
    {
        return [
            'single item' => [1, 'o-layout-grid--cols-1@md', 'o-layout-grid--cols-1@lg'],
            'two items' => [2, 'o-layout-grid--cols-2@md', 'o-layout-grid--cols-2@lg'],
            'three items' => [3, 'o-layout-grid--cols-2@md', 'o-layout-grid--cols-3@lg'],
            'four items' => [4, 'o-layout-grid--cols-2@md', 'o-layout-grid--cols-4@lg'],
            'six items prefers three columns' => [6, 'o-layout-grid--cols-2@md', 'o-layout-grid--cols-3@lg'],
            'eight items keeps four columns' => [8, 'o-layout-grid--cols-2@md', 'o-layout-grid--cols-4@lg'],
        ];
    }

    #[DataProvider('provideVisibleChildren')]
    public function testDecorateSplitsChildrenIntoVisibleAndHidden(
        mixed $fieldValue,
        int $amountOfChildren,
        int $expectedVisible,
        int $expectedHidden
    ): void
    {
        $fields = $fieldValue === null ? [] : ['mod_menu_visible_children' => $fieldValue];
        $listing = new Listing($fields, null);

        $result = $listing->decorate([
            'menu' => [
                'items' => [
                    ['id' => 1, 'children' => array_fill(0, $amountOfChildren, ['id' => 2])],
                ],
            ],
        ]);

        $item = $result['menu']['items'][0];
        $this->assertCount($expectedVisible, $item['visibleChildren']);
        $this->assertCount($expectedHidden, $item['hiddenChildren']);
        $this->assertSame($expectedHidden > 0, $item['hasHiddenChildren']);
    }

    public static function provideVisibleChildren(): array
    {
        return [
            'defaults to three when not set' => [null, 5, 3, 2],
            'uses selected value' => ['4', 5, 4, 1],
            'shows all when fewer than selected' => ['4', 4, 4, 0],
            'clamps below minimum' => ['1', 5, 2, 3],
            'clamps above maximum' => ['9', 7, 5, 2],
            'falls back on invalid value' => ['abc', 5, 3, 2],
            'handles items without children' => ['3', 0, 0, 0],
        ];
    }
}