<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class AppModeTest extends TestCase
{
    private function createSut(array $query = [], array $cookies = [], bool $hasMenu = true): AppMode
    {
        $wpService = new FakeWpService([
            'addAction'    => true,
            'addFilter'    => true,
            'hasNavMenu'   => $hasMenu,
            'applyFilters' => fn($hook, $value) => $value,
        ]);

        return new AppMode($wpService, $this->createMock(EnqueueManagerInterface::class), $query, $cookies);
    }

    #[TestDox('is active with ?app=1 or the app mode cookie')]
    public function testIsActive(): void
    {
        $this->assertTrue($this->createSut(['app' => '1'])->isActive());
        $this->assertTrue($this->createSut([], [AppMode::COOKIE_NAME => '1'])->isActive());
        $this->assertFalse($this->createSut()->isActive());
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
