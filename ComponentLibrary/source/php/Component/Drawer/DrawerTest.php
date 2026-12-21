<?php

use ComponentLibrary\Component\Drawer\Drawer;
use ComponentLibrary\Component\Drawer\DrawerData;

class DrawerTest extends PHPUnit\Framework\TestCase
{
    public function testIsDefined()
    {
        $this->assertTrue(class_exists(Drawer::class));
    }

    public function testAcceptsToggleButtonArgs()
    {
        $label = 'Test label';
        $component = $this->createDrawer(['toggleButtonData' => ['text' => $label]]);

        $this->assertEquals($label, $component->getData()['toggleButtonData']['text']);
    }

    public function testToggleButtonDataIsNullWhenEmpty()
    {
        $component = $this->createDrawer();

        $this->assertNull($component->getData()['toggleButtonData']);
    }

    public function testIdIsPrefixedAndUsesSuppliedId()
    {
        $component = $this->createDrawer(['id' => 'foo']);

        $this->assertEquals('drawer-foo', $component->getData()['id']);
    }

    public function testIdFallsBackToUid()
    {
        $component = $this->createDrawer();

        $this->assertEquals('drawer-' . $component->getUid(), $component->getData()['id']);
    }

    public function testToggleButtonTargetsDrawerPopover()
    {
        $component = $this->createDrawer(['id' => 'foo', 'toggleButtonData' => ['text' => 'Menu']]);
        $attributeList = $component->getData()['toggleButtonData']['attributeList'];

        $this->assertEquals('drawer-foo', $attributeList['popovertarget']);
        $this->assertEquals('drawer-foo', $attributeList['aria-controls']);
    }

    public function testToggleButtonGetsToggleClass()
    {
        $component = $this->createDrawer(['toggleButtonData' => ['text' => 'Menu']]);

        $this->assertContains('c-drawer__toggle', $component->getData()['toggleButtonData']['classList']);
    }

    public function testAddsBaseClassToClassList()
    {
        $component = $this->createDrawer();

        $this->assertContains('c-drawer', $component->getData()['classList']);
    }

    public function testSlotsWithoutDataAreFlaggedAsEmpty()
    {
        $data = $this->createDrawer()->getData();

        $this->assertFalse($data['searchSlotHasData']);
        $this->assertFalse($data['menuSlotHasData']);
        $this->assertFalse($data['afterMenuSlotHasData']);
    }

    /**
     * Creates a drawer with the component's default data merged with the supplied data,
     * mirroring how the component is instantiated at runtime.
     */
    private function createDrawer(array $data = []): Drawer
    {
        return new Drawer(
            array_merge(get_object_vars(new DrawerData()), $data),
            new \ComponentLibrary\Cache\StaticCache(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
    }
}
