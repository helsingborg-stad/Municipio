<?php

declare(strict_types=1);

namespace Modularity\Editor;

use PHPUnit\Framework\TestCase;

final class ModuleEditorsTest extends TestCase
{
    public function testDropdownContainsBothEditorsInOrder(): void
    {
        $nodes = ModuleEditors::adminBarNodes('/classic', '/frontend');
        self::assertStringContainsString('dashicons-block-default', $nodes[0]['title']);
        self::assertSame([false, '/classic', '/frontend'], array_column($nodes, 'href'));
        self::assertSame(['modularity_editor', 'modularity_editor'], array_column($nodes, 'parent'));
    }

    public function testSingleEditorIsLinkedDirectly(): void
    {
        foreach ([['/classic', null], [null, '/frontend']] as [$classic, $frontend]) {
            $nodes = ModuleEditors::adminBarNodes($classic, $frontend);
            self::assertCount(1, $nodes);
            self::assertStringContainsString('dashicons-block-default', $nodes[0]['title']);
            self::assertSame($classic ?? $frontend, $nodes[0]['href']);
        }
    }

    public function testNoEditorsMeansNoAdminBarItem(): void
    {
        self::assertSame([], ModuleEditors::adminBarNodes(null, null));
    }
}
