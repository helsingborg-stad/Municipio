<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Implementations\FakeAcfService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class AppSettingsTest extends TestCase
{
    private function createSut(array $fields): AppSettings
    {
        return new AppSettings(new FakeAcfService(['getField' => fn(string $name) => $fields[$name] ?? null]));
    }

    #[TestDox('is enabled only when turned on and there is at least one tab')]
    public function testIsEnabled(): void
    {
        $tabs = [['link' => 'https://example.com/', 'label' => 'Hem', 'icon' => 'home', 'title' => '']];

        $this->assertTrue($this->createSut(['app_enabled' => true, 'app_tabs' => $tabs])->isEnabled());
        $this->assertFalse($this->createSut(['app_enabled' => true, 'app_tabs' => []])->isEnabled());
        $this->assertFalse($this->createSut(['app_tabs' => $tabs])->isEnabled());
    }

    #[TestDox('maps tab rows and skips incomplete ones')]
    public function testTabs(): void
    {
        $sut = $this->createSut(['app_tabs' => [
            ['link' => 'https://example.com/kalender/', 'label' => 'Evenemang', 'icon' => 'event', 'title' => 'Kalender'],
            ['link' => '', 'label' => 'Tom'],
            ['link' => 'https://example.com/', 'label' => ''],
        ]]);

        $this->assertSame([
            ['label' => 'Evenemang', 'href' => 'https://example.com/kalender/', 'description' => 'Kalender', 'icon' => ['icon' => 'event']],
        ], $sut->getTabs());
    }

    #[TestDox('uses defaults for settings that have not been saved')]
    public function testDefaults(): void
    {
        $sut = $this->createSut([]);

        $this->assertSame('MunicipioApp', $sut->getUserAgentToken());
        $this->assertSame('secondary', $sut->getBarColor());
        $this->assertSame('secondary', $sut->getActiveTabColor());
        $this->assertSame('icon_label', $sut->getTabStyle());
        $this->assertSame(['event'], $sut->getFavoritePostTypes());
        $this->assertTrue($sut->isShareEnabled());
        $this->assertFalse($sut->limitsPages());
        $this->assertTrue($sut->includesSubPages());
    }

    #[TestDox('turns favorites off and ignores unknown appearance values')]
    public function testOverrides(): void
    {
        $sut = $this->createSut([
            'app_favorites_enabled'   => false,
            'app_favorite_post_types' => ['event'],
            'app_bar_color'           => 'hotpink',
            'app_tab_style'           => 'icon',
            'app_pages_scope'         => 'selected',
        ]);

        $this->assertSame([], $sut->getFavoritePostTypes());
        $this->assertSame('secondary', $sut->getBarColor());
        $this->assertSame('icon', $sut->getTabStyle());
        $this->assertTrue($sut->limitsPages());
    }
}
