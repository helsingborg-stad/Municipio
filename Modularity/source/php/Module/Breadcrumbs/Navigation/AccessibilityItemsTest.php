<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AccessibilityItemsTest extends TestCase
{
    #[TestDox('get() includes the print item on singular pages')]
    public function testIncludesPrintItemOnSingularPages(): void
    {
        $items = (new AccessibilityItems($this->wpService(isPage: true)))->get();

        $this->assertArrayHasKey('print', $items);
        $this->assertSame('window.print();return false;', $items['print']['script']);
    }

    #[TestDox('get() returns no items outside singular pages')]
    public function testReturnsNoItemsOutsideSingularPages(): void
    {
        $this->assertSame([], (new AccessibilityItems($this->wpService()))->get());
    }

    #[TestDox('get() applies the accessibility items filter')]
    public function testAppliesFilter(): void
    {
        $wpService = $this->wpService(isPage: true);

        (new AccessibilityItems($wpService))->get();

        $this->assertSame('Municipio/Accessibility/Items', $wpService->methodCalls['applyFilters'][0][0]);
        $this->assertSame('accessibility_items', $wpService->methodCalls['applyFiltersDeprecated'][0][0]);
    }

    private function wpService(bool $isPage = false): FakeWpService
    {
        return new FakeWpService([
            'isSingle'               => false,
            'isPage'                 => $isPage,
            '__'                     => fn ($text) => $text,
            'applyFiltersDeprecated' => fn ($hook, $args) => $args[0],
            'applyFilters'           => fn ($hook, $value) => $value,
        ]);
    }
}
