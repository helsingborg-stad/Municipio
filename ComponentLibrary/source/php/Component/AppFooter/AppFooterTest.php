<?php

namespace ComponentLibrary\Component\AppFooter;

use ComponentLibrary\Cache\CacheInterface;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;
use PHPUnit\Framework\TestCase;

class AppFooterTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestDox('config describes the appFooter component')]
    public function testConfig()
    {
        $config = require_once __DIR__ . '/config.php';

        $this->assertInstanceOf(ComponentConfig::class, $config);
        $this->assertSame('appFooter', $config->slug);
        $this->assertSame(AppFooterData::class, $config->data);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('keeps menu items for the nav, accepts icon names and skips incomplete items')]
    public function testItems()
    {
        $items = $this->create(['items' => [
            ['id' => 1, 'label' => 'Hem', 'href' => '/hem/', 'icon' => ['icon' => 'home'], 'active' => 1, 'ancestor' => false],
            ['label' => 'Evenemang', 'href' => '/kalender/', 'icon' => 'calendar_month'],
            ['label' => '', 'href' => '/tom/'],
            'not an item',
        ]])->getData()['items'];

        $this->assertCount(2, $items);
        $this->assertSame(1, $items[0]['id'], 'Other menu item keys are kept');
        $this->assertSame(['icon' => 'home', 'size' => 'lg', 'filled' => true], $items[0]['icon']);
        $this->assertTrue($items[0]['active']);
        $this->assertSame(['icon' => 'calendar_month', 'size' => 'lg', 'filled' => false], $items[1]['icon']);
        $this->assertFalse($items[1]['active']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('with icon only, the label is kept for screen readers')]
    public function testIconOnlyLabel()
    {
        $items = $this->create(['iconOnly' => true, 'items' => [['label' => 'Mitt kort', 'href' => '/mitt-kort/']]])->getData()['items'];

        $this->assertSame('<span class="u-sr__only">Mitt kort</span>', $items[0]['label']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('adds modifiers for colour and icon only')]
    public function testModifiers()
    {
        $classList = $this->create(['color' => 'primary', 'iconOnly' => true])->getData()['classList'];

        $this->assertContains('c-appfooter--primary', $classList);
        $this->assertContains('c-appfooter--icon-only', $classList);
        $this->assertNotContains('c-appfooter--icon-only', $this->create()->getData()['classList']);
    }

    private function create(array $data = []): AppFooter
    {
        return new AppFooter(
            array_merge(['items' => [], 'iconOnly' => false, 'color' => 'secondary', 'ariaLabel' => 'App navigation', 'componentElement' => 'nav'], $data),
            $this->createMock(CacheInterface::class),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
    }
}
