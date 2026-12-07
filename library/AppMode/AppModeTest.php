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
            'doAction'           => null,
            'nocacheHeaders'     => null,
            'addFilter'          => true,
            'applyFilters'       => fn($hook, $value) => $value,
            'homeUrl'            => fn($path = '') => 'https://kulturkortet.se' . $path,
            'isSingular'         => false,
            'isArchive'          => false,
            'isPostTypeArchive'  => false,
            'getBloginfo'        => 'Kulturkortet',
        ], ...$wp]);

        return new AppMode($wpService, $this->createMock(EnqueueManagerInterface::class), $this->createSettings($settings), $query, $cookies, $userAgent, $requestUri);
    }

    #[TestDox('is active in the app (user agent token), with ?app=1 or the session cookie')]
    public function testIsActive(): void
    {
        $this->assertTrue($this->createSut([], [], [], self::APP)->isActive());
        $this->assertTrue($this->createSut(['app' => '1'])->isActive());
        $this->assertTrue($this->createSut([], [AppMode::COOKIE_NAME => '1'])->isActive());
    }

    #[TestDox('regular visitors always see the website')]
    public function testRegularVisitorsSeeTheWebsite(): void
    {
        $this->assertFalse($this->createSut()->isActive());
        $this->assertFalse($this->createSut([], ['municipio_app_mode' => '1'])->isActive(), 'Old one-year cookie is ignored');
    }

    #[TestDox('?app=0 turns app mode off, even in the app')]
    public function testQueryTurnsOff(): void
    {
        $this->assertFalse($this->createSut(['app' => '0'], [AppMode::COOKIE_NAME => '1'])->isActive());
        $this->assertFalse($this->createSut(['app' => '0'], [], [], self::APP)->isActive());
    }

    #[TestDox('is never active when app mode is turned off in the settings')]
    public function testRequiresEnabledSetting(): void
    {
        $this->assertFalse($this->createSut(['app' => '1'], [], ['isEnabled' => false], self::APP)->isActive());
    }

    #[TestDox('uses the app identifier from the settings')]
    public function testCustomUserAgentToken(): void
    {
        $this->assertTrue($this->createSut([], [], ['getUserAgentToken' => 'KulturkortetApp'], 'Mozilla KulturkortetApp/2')->isActive());
        $this->assertFalse($this->createSut([], [], ['getUserAgentToken' => 'KulturkortetApp'], self::APP)->isActive());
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
        $this->assertSame([true, false], array_column($data['appTabMenu'], 'active'));
        $this->assertSame('Kulturkortet', $data['appBar']['title']);
        $this->assertNull($data['appConfig']['pages']);

        $this->assertSame(['isAppMode' => false], $this->createSut()->addViewData([]));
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

    #[TestDox('removes the print button in app mode only')]
    public function testRemovePrintItem(): void
    {
        $items = ['print' => ['icon' => 'print'], 'listen' => ['icon' => 'volume_up']];

        $this->assertSame(['listen' => ['icon' => 'volume_up']], $this->createSut(['app' => '1'])->removePrintItem($items));
        $this->assertSame($items, $this->createSut()->removePrintItem($items));
    }

    #[TestDox('adds a LiteSpeed vary cookie when app mode is enabled')]
    public function testVaryCookie(): void
    {
        $this->assertSame(['other', AppMode::COOKIE_NAME], $this->createSut()->addVaryCookie(['other']));
        $this->assertSame([], $this->createSut([], [], ['isEnabled' => false])->addVaryCookie([]));
    }

    #[TestDox('a page in app mode is not cached for a request without the cookie (the app\'s first request)')]
    public function testPreventCachingWithoutCookie(): void
    {
        foreach ([[[], [], self::APP], [['app' => '1'], [], self::BROWSER]] as [$query, $cookies, $userAgent]) {
            $this->createSut($query, $cookies, [], $userAgent)->preventCachingWithoutCookie();
            $this->assertSame([['litespeed_control_set_nocache', 'Municipio app mode without cookie']], $this->wpService->methodCalls['doAction'] ?? null);
        }
    }

    #[TestDox('the website, and app mode with the cookie, can be cached as usual')]
    public function testCachingAllowed(): void
    {
        foreach ([[[], [], self::BROWSER], [[], [AppMode::COOKIE_NAME => '1'], self::APP]] as [$query, $cookies, $userAgent]) {
            $this->createSut($query, $cookies, [], $userAgent)->preventCachingWithoutCookie();
            $this->assertArrayNotHasKey('doAction', $this->wpService->methodCalls);
        }
    }

    #[TestDox('passes the app identifier to the browser script')]
    public function testUserAgentTokenInConfig(): void
    {
        $this->assertSame('MunicipioApp', $this->createSut(['app' => '1'])->addViewData([])['appConfig']['userAgentToken']);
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

    #[TestDox('removes the breadcrumbs in app mode (the app header has a back button)')]
    public function testBreadcrumbs(): void
    {
        $data = ['breadcrumbMenu' => ['items' => [['label' => 'Hem']]]];

        $this->assertSame([], $this->createSut(['app' => '1'])->addViewData($data)['breadcrumbMenu']['items']);
        $this->assertCount(1, $this->createSut()->addViewData($data)['breadcrumbMenu']['items']);
    }
}
