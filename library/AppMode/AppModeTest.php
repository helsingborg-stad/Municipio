<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\AppMode\Settings\AppSettingsInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class AppModeTest extends TestCase
{
    private const BROWSER = 'Mozilla/5.0 (iPhone) Safari/604.1';

    private const APP = 'Mozilla/5.0 (iPhone) AppleWebKit/605.1.15 MunicipioApp/1.0';

    private FakeWpService $wpService;

    private function createSettings(array $overrides = []): AppSettingsInterface
    {
        $values = array_merge([
            'isEnabled'            => true,
            'getAppName'           => '',
            'getStartUrl'          => 'https://kulturkortet.se/hem/',
            'getUserAgentToken'    => 'MunicipioApp',
            'getTabs'              => [
                ['label' => 'Hem', 'href' => 'https://kulturkortet.se/hem/', 'description' => 'Kulturkortet', 'icon' => ['icon' => 'home']],
                ['label' => 'Evenemang', 'href' => 'https://kulturkortet.se/kalender/', 'description' => '', 'icon' => ['icon' => 'event']],
            ],
            'limitsPages'          => false,
            'getPageUrls'          => [],
            'includesSubPages'     => true,
            'getBarColor'          => 'secondary',
            'getActiveTabColor'    => 'secondary',
            'getTabStyle'          => 'icon_label',
            'isShareEnabled'       => true,
        ], $overrides);

        $settings = $this->createMock(AppSettingsInterface::class);
        foreach ($values as $method => $value) {
            $settings->method($method)->willReturn($value);
        }

        return $settings;
    }

    private function createSut(array $query = [], array $cookies = [], array $settings = [], string $userAgent = self::BROWSER, string $requestUri = '/hem/', array $wp = []): AppMode
    {
        $wpService = $this->wpService = new FakeWpService([...[
            'addAction'          => true,
            'addFilter'          => true,
            'addQueryArg'        => fn($key, $value, $url) => $url . (str_contains($url, '?') ? '&' : '?') . $key . '=' . $value,
            'removeQueryArg'     => fn($key, $url) => $url,
            'applyFilters'       => fn($hook, $value) => $value,
            'homeUrl'            => fn($path = '') => 'https://kulturkortet.se' . $path,
            'isSingular'         => false,
            'isArchive'          => false,
            'isPostTypeArchive'  => false,
            'getBloginfo'        => 'Kulturkortet',
        ], ...$wp]);

        return new AppMode($wpService, $this->createMock(EnqueueManagerInterface::class), $this->createSettings($settings), $query, $requestUri);
    }

    public function testModeIsSelectedOnlyByQueryString(): void
    {
        $this->assertTrue($this->createSut(['app' => '1'])->isActive());
        $this->assertFalse($this->createSut()->isActive());
        $this->assertFalse($this->createSut([], ['municipio_app' => '1'], [], self::APP)->isActive());
        $this->assertFalse($this->createSut(['app' => '0'], [], [], self::APP)->isActive());
        $this->assertFalse($this->createSut(['app' => '1'], settings: ['isEnabled' => false])->isActive());
    }

    #[TestDox('adds body classes for app mode and its appearance')]
    public function testBodyClass(): void
    {
        $settings = ['getBarColor' => 'primary', 'getActiveTabColor' => 'secondary', 'getTabStyle' => 'icon'];

        $this->assertSame(
            'home is-app-mode app-bar-color--primary app-tab-color--secondary app-tab-style--icon',
            $this->createSut(['app' => '1'], [], $settings)->addBodyClass('home')
        );
        $this->assertSame('home', $this->createSut()->addBodyClass('home'));
    }

    #[TestDox('adds tabs, app bar and the app name on the start page to the view data')]
    public function testViewData(): void
    {
        $data = $this->createSut(['app' => '1'], [], ['getAppName' => 'Kulturkortet'])->addViewData([]);

        $this->assertTrue($data['isAppMode']);
        $this->assertTrue($data['viewMode']('app'));
        $this->assertFalse($data['viewMode']('default'));
        $this->assertTrue($data['viewMode'](ViewMode::App));
        $this->assertFalse($data['viewMode']('unknown'));
        $this->assertSame([true, false], array_column($data['appTabMenu'], 'active'));
        $this->assertSame('Kulturkortet', $data['appBar']['title']);
        $this->assertNull($data['appConfig']['pages']);

        $default = $this->createSut()->addViewData([]);
        $this->assertTrue($default['viewMode']('default'));
        $this->assertFalse($default['viewMode']('app'));
        $this->assertFalse($default['isAppMode']);
    }

    #[TestDox('lists the pages in the app when only selected pages are part of it')]
    public function testAppPages(): void
    {
        $sut = $this->createSut(['app' => '1'], [], [
            'limitsPages'      => true,
            'getPageUrls'      => ['https://kulturkortet.se/har-galler-kortet/', 'https://kulturkortet.se/'],
            'includesSubPages' => false,
        ]);

        $this->assertSame(
            ['exact' => ['/hem/', '/har-galler-kortet/', '/'], 'prefix' => ['/hem/', '/kalender/']],
            $sut->getAppPages('https://kulturkortet.se/hem/')
        );
    }

    #[TestDox('adds the app query argument to permalinks only after routing, not while post types are registered')]
    public function testPermalinkFiltersAfterRouting(): void
    {
        $sut = $this->createSut(['app' => '1']);
        $filtered = fn(): array => array_values(array_filter(
            array_column($this->wpService->methodCalls['addFilter'] ?? [], 0),
            fn(string $hook): bool => str_ends_with($hook, '_link'),
        ));

        $sut->addHooks();
        $this->assertSame([], $filtered());
        $this->assertContains(['template_redirect', [$sut, 'addPermalinkFilters']], $this->wpService->methodCalls['addAction']);

        $sut->addPermalinkFilters();
        $this->assertSame(['post_link', 'page_link', 'post_type_link'], $filtered());
    }

    public function testAppPermalinks(): void
    {
        $settings = ['limitsPages' => true, 'getPageUrls' => ['https://kulturkortet.se/info/'], 'includesSubPages' => false];
        $sut = $this->createSut(['app' => '1'], settings: $settings);
        $this->assertSame('https://kulturkortet.se/info/?app=1', $sut->addAppToPermalink('https://kulturkortet.se/info/'));
        $this->assertSame('https://kulturkortet.se/kalender/event/?app=1', $sut->addAppToPermalink('https://kulturkortet.se/kalender/event/'));
        $this->assertSame('https://kulturkortet.se/info/child/', $sut->addAppToPermalink('https://kulturkortet.se/info/child/'));
        $this->assertSame('https://other.example/info/', $sut->addAppToPermalink('https://other.example/info/'));
        $this->assertSame('https://kulturkortet.se/info/', $this->createSut(settings: $settings)->addAppToPermalink('https://kulturkortet.se/info/'));
        $this->assertSame('https://kulturkortet.se/hem/?app=1', $sut->addViewData([])['appTabMenu'][0]['href']);
    }

    #[TestDox('removes the print button in app mode only')]
    public function testRemovePrintItem(): void
    {
        $items = ['print' => ['icon' => 'print'], 'listen' => ['icon' => 'volume_up']];

        $this->assertSame(['listen' => ['icon' => 'volume_up']], $this->createSut(['app' => '1'])->removePrintItem($items));
        $this->assertSame($items, $this->createSut()->removePrintItem($items));
    }

    #[TestDox('adds the share button on single posts, unless turned off in the settings')]
    public function testShare(): void
    {
        $wp = [
            'isSingular'          => true,
            'getQueriedObjectId'  => 12,
            'getTheTitle'         => 'Jazz &amp; blues',
            'getPermalink'        => 'https://kulturkortet.se/kalender/jazz/',
        ];

        $this->assertSame(
            ['title' => 'Jazz & blues', 'url' => 'https://kulturkortet.se/kalender/jazz/'],
            $this->createSut(['app' => '1'], wp: $wp)->addViewData([])['appShare'],
        );
        $this->assertArrayNotHasKey('appShare', $this->createSut(['app' => '1'], settings: ['isShareEnabled' => false], wp: $wp)->addViewData([]));
        $this->assertArrayNotHasKey('appShare', $this->createSut(['app' => '1'])->addViewData([]));
    }

    #[TestDox('shows the archive title in the app bar as the page heading instead of above the list')]
    public function testArchiveTitle(): void
    {
        $data = $this->createSut(['app' => '1'])->addViewData(['archiveTitle' => 'Evenemang']);

        $this->assertSame('', $data['archiveTitle']);
        $this->assertSame(1, $data['appBar']['titleHeadingLevel']);
        $this->assertSame('Evenemang', $this->createSut()->addViewData(['archiveTitle' => 'Evenemang'])['archiveTitle']);
    }

    #[TestDox('hides the helper navigation in app mode only')]
    public function testHelperNavigation(): void
    {
        $this->assertFalse($this->createSut(['app' => '1'])->hideHelperNavigation(true));
        $this->assertTrue($this->createSut()->hideHelperNavigation(true));
    }

    #[TestDox('removes the breadcrumbs in app mode (the app header has a back button)')]
    public function testBreadcrumbs(): void
    {
        $data = ['breadcrumbMenu' => ['items' => [['label' => 'Hem']]]];

        $this->assertSame([], $this->createSut(['app' => '1'])->addViewData($data)['breadcrumbMenu']['items']);
        $this->assertCount(1, $this->createSut()->addViewData($data)['breadcrumbMenu']['items']);
    }
}
