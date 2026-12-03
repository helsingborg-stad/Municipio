<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class AppModeTest extends TestCase
{
    private function createSut(array $query = [], array $cookies = [], bool $hasMenu = true, string $userAgent = 'Mozilla/5.0 (iPhone) Safari/604.1'): AppMode
    {
        $wpService = new FakeWpService([
            'addAction'    => true,
            'addFilter'    => true,
            'hasNavMenu'   => $hasMenu,
            'applyFilters' => fn($hook, $value) => $value,
        ]);

        return new AppMode($wpService, $this->createMock(EnqueueManagerInterface::class), $query, $cookies, $userAgent);
    }

    #[TestDox('is active with ?app=1 or the app mode cookie')]
    public function testIsActive(): void
    {
        $this->assertTrue($this->createSut(['app' => '1'])->isActive());
        $this->assertTrue($this->createSut([], [AppMode::COOKIE_NAME => '1'])->isActive());
        $this->assertFalse($this->createSut()->isActive());
    }

    #[TestDox('is active in the app, recognized by the token in its user agent')]
    public function testIsActiveInAppUserAgent(): void
    {
        $appUserAgent = 'Mozilla/5.0 (iPhone) AppleWebKit/605.1.15 MunicipioApp/1.0';

        $this->assertTrue($this->createSut([], [], true, $appUserAgent)->isActive());
        $this->assertFalse($this->createSut(['app' => '0'], [], true, $appUserAgent)->isActive());
    }

    #[TestDox('is never active for regular visitors without the app or a preview cookie')]
    public function testRegularVisitorsSeeTheWebsite(): void
    {
        $this->assertFalse($this->createSut()->isActive());
        $this->assertFalse($this->createSut([], ['municipio_app_mode' => '1'])->isActive(), 'Old one-year cookie is ignored');
    }

    #[TestDox('?app=0 turns app mode off even with the cookie')]
    public function testQueryOverridesCookie(): void
    {
        $this->assertFalse($this->createSut(['app' => '0'], [AppMode::COOKIE_NAME => '1'])->isActive());
    }

    #[TestDox('is never active when no tab bar menu is assigned')]
    public function testRequiresTabBarMenu(): void
    {
        $this->assertFalse($this->createSut(['app' => '1'], [], false)->isActive());
    }

    #[TestDox('adds a body class and a LiteSpeed vary cookie')]
    public function testBodyClassAndVaryCookie(): void
    {
        $this->assertSame('home is-app-mode', $this->createSut(['app' => '1'])->addBodyClass('home'));
        $this->assertSame('home', $this->createSut()->addBodyClass('home'));
        $this->assertSame(['other', AppMode::COOKIE_NAME], $this->createSut()->addVaryCookie(['other']));
        $this->assertSame([], $this->createSut([], [], false)->addVaryCookie([]));
    }

    #[TestDox('removes the print button in app mode only')]
    public function testRemovePrintItem(): void
    {
        $items = ['print' => ['icon' => 'print'], 'listen' => ['icon' => 'volume_up']];

        $this->assertSame(['listen' => ['icon' => 'volume_up']], $this->createSut(['app' => '1'])->removePrintItem($items));
        $this->assertSame($items, $this->createSut()->removePrintItem($items));
    }
}
