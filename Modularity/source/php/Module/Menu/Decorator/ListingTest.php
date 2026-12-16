<?php

declare(strict_types=1);

namespace Modularity\Module\Menu\Decorator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ListingTest extends TestCase
{
    #[DataProvider('provideSlidesPerPage')]
    public function testDecorateSetsSlidesPerPageFromAmountOfItems(
        int $amountOfItems,
        bool $spaced,
        int $expectedSlidesPerPage
    ): void
    {
        $listing = new Listing($spaced ? ['mod_menu_spaced' => true] : [], null);

        $result = $listing->decorate([
            'menu' => [
                'items' => array_fill(0, $amountOfItems, ['id' => 1]),
            ],
        ]);

        $this->assertSame($expectedSlidesPerPage, $result['slider']['slidesPerPage']);
    }

    public static function provideSlidesPerPage(): array
    {
        return [
            'single item' => [1, false, 1],
            'two items' => [2, false, 2],
            'three items' => [3, false, 3],
            'four items' => [4, false, 4],
            'six items prefers three columns' => [6, false, 3],
            'eight items keeps four columns' => [8, false, 4],
            'spaced caps at three columns' => [8, true, 3],
        ];
    }

    public function testDecorateFramesWrappedListingWithoutSpacing(): void
    {
        $listing = new Listing(['mod_menu_wrapped' => true], null);

        $result = $listing->decorate(['menu' => ['items' => [['id' => 1]]]]);

        $this->assertSame(['mod-menu__wrapper', 'u-shadow--1'], $result['wrapperClasses']);
    }

    public function testDecorateUsesNarrowOnlySliderForSpacedListing(): void
    {
        $listing = new Listing(['mod_menu_wrapped' => true, 'mod_menu_spaced' => true], null);

        $result = $listing->decorate(['menu' => ['items' => [['id' => 1]]]]);

        $this->assertSame(['mod-menu__wrapper'], $result['wrapperClasses']);
        $this->assertTrue($result['slider']['narrowOnly']);
        $this->assertTrue($result['slider']['hideNavigationOnTouch']);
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