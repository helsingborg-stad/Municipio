<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class AppNavigationTest extends TestCase
{
    private const HOME = 'https://kulturkortet.se/';

    private function items(): array
    {
        return [
            ['label' => 'Hem', 'href' => 'https://kulturkortet.se/', 'description' => 'Kulturkortet'],
            ['label' => 'Evenemang', 'href' => 'https://kulturkortet.se/kalender/', 'description' => ''],
            ['label' => 'Mitt kort', 'href' => 'https://kulturkortet.se/mitt-kort/', 'description' => 'Mitt Kulturkort'],
            ['label' => 'Extern', 'href' => 'https://example.com/kalender/'],
        ];
    }

    private function activeLabels(string $url): array
    {
        $tabs = (new AppNavigation($this->items(), $url, self::HOME))->getTabs();

        return array_values(array_map(fn($t) => $t['label'], array_filter($tabs, fn($t) => $t['active'])));
    }

    #[TestDox('the home tab is only active on the home page')]
    public function testHomeIsOnlyActiveOnHomePage(): void
    {
        $this->assertSame(['Hem'], $this->activeLabels('https://kulturkortet.se/'));
        $this->assertSame([], $this->activeLabels('https://kulturkortet.se/om-kulturkortet/'));
    }

    #[TestDox('the longest matching tab is active on sub pages')]
    public function testSubPageActivatesParentTab(): void
    {
        $this->assertSame(['Evenemang'], $this->activeLabels('https://kulturkortet.se/kalender/jul-pa-fredriksdal/?date=2026-12-04'));
        $this->assertSame(['Mitt kort'], $this->activeLabels('https://kulturkortet.se/mitt-kort'));
    }

    #[TestDox('the bar uses the tab description on a tab, and the page title with a back link below it')]
    public function testBar(): void
    {
        $this->assertSame(
            ['title' => 'Mitt Kulturkort', 'backUrl' => null],
            (new AppNavigation($this->items(), 'https://kulturkortet.se/mitt-kort/', self::HOME))->getBar()
        );
        $this->assertSame(
            ['title' => 'Jul på Fredriksdal', 'backUrl' => 'https://kulturkortet.se/kalender/'],
            (new AppNavigation($this->items(), 'https://kulturkortet.se/kalender/jul/', self::HOME, 'Jul på Fredriksdal'))->getBar()
        );
        $this->assertSame(
            ['title' => 'Evenemang', 'backUrl' => 'https://kulturkortet.se/kalender/'],
            (new AppNavigation($this->items(), 'https://kulturkortet.se/kalender/jul/', self::HOME))->getBar(),
            'Without a page title, the tab title'
        );
        $this->assertSame(
            ['title' => 'Här gäller kortet', 'backUrl' => self::HOME],
            (new AppNavigation($this->items(), 'https://kulturkortet.se/har-galler-kortet/', self::HOME, 'Här gäller kortet'))->getBar()
        );
    }

    #[TestDox('works on sites installed in a subdirectory')]
    public function testSubdirectorySite(): void
    {
        $items = [
            ['label' => 'Hem', 'href' => 'http://localhost:8080/kulturkortet/'],
            ['label' => 'Evenemang', 'href' => 'http://localhost:8080/kulturkortet/kalender/'],
        ];
        $tabs = (new AppNavigation($items, 'http://localhost:8080/kulturkortet/kalender/x/', 'http://localhost:8080/kulturkortet/'))->getTabs();

        $this->assertSame([false, true], array_map(fn($t) => $t['active'], $tabs));
    }
}
