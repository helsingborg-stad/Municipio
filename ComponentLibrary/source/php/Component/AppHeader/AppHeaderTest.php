<?php

namespace ComponentLibrary\Component\AppHeader;

use ComponentLibrary\Cache\CacheInterface;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;
use PHPUnit\Framework\TestCase;

class AppHeaderTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestDox('config describes the appHeader component')]
    public function testConfig()
    {
        $config = require_once __DIR__ . '/config.php';

        $this->assertInstanceOf(ComponentConfig::class, $config);
        $this->assertSame('appHeader', $config->slug);
        $this->assertSame(AppHeaderData::class, $config->data);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('adds the colour modifier and falls back to secondary')]
    public function testColorModifier()
    {
        $this->assertContains('c-appheader--primary', $this->create(['color' => 'primary'])->getData()['classList']);
        $this->assertContains('c-appheader--secondary', $this->create(['color' => 'hotpink'])->getData()['classList']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('shows a back button only with a back link')]
    public function testBackButton()
    {
        $this->assertTrue($this->create(['backHref' => '/kalender/'])->getData()['hasBackButton']);
        $this->assertFalse($this->create()->getData()['hasBackButton']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('the before and after slots are empty by default')]
    public function testEmptySlots()
    {
        $data = $this->create()->getData();

        $this->assertFalse($data['beforeHasData']);
        $this->assertFalse($data['afterHasData']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('the title is a heading for assistive technology only with a heading level from 1 to 6')]
    public function testTitleHeadingLevel()
    {
        $this->assertSame([], $this->create()->getData()['titleAttributes']);
        $this->assertSame(['role' => 'heading', 'aria-level' => '1'], $this->create(['titleHeadingLevel' => 1])->getData()['titleAttributes']);
        $this->assertSame([], $this->create(['titleHeadingLevel' => 7])->getData()['titleAttributes']);
    }

    private function create(array $data = []): AppHeader
    {
        return new AppHeader(
            array_merge(['title' => 'Kulturkortet', 'backHref' => '', 'backLabel' => 'Back', 'color' => 'secondary', 'componentElement' => 'header', 'titleHeadingLevel' => 0], $data),
            $this->createMock(CacheInterface::class),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
    }
}
