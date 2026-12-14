<?php

declare(strict_types=1);

namespace Modularity\Editor;

use PHPUnit\Framework\TestCase;

final class ModuleBlockEditorTest extends TestCase
{
    public function testOnlyOneMatchingBlockCanBeSaved(): void
    {
        $editor = new ModuleBlockEditor('mod-image');
        $block = [
            'blockName' => 'acf/mod-image',
            'innerHTML' => '',
            'innerBlocks' => [],
            'attrs' => ['data' => ['field_image' => 123]],
        ];
        self::assertTrue($editor->isValidTemplate([$block]));
        self::assertFalse($editor->isValidTemplate([]));
        self::assertFalse($editor->isValidTemplate([$block, $block]));
        self::assertFalse($editor->isValidTemplate([['blockName' => 'acf/mod-text'] + $block]));
        self::assertFalse($editor->isValidTemplate([['innerBlocks' => [$block]] + $block]));
        self::assertFalse($editor->isValidTemplate([['innerHTML' => 'extra'] + $block]));
        self::assertFalse($editor->isValidTemplate([['attrs' => []] + $block]));
    }

    public function testOnlyTheMatchingEditorIsLocked(): void
    {
        $editor = new ModuleBlockEditor('mod-image');
        $context = (object) ['post' => (object) ['post_type' => 'page']];
        self::assertSame([], $editor->settings([], $context));
        $context->post->post_type = 'mod-image';
        $settings = $editor->settings([], $context);
        self::assertSame('all', $settings['templateLock']);
        self::assertSame(['acf/mod-image'], $settings['allowedBlockTypes']);
        self::assertFalse($settings['canLockBlocks']);
        self::assertFalse($settings['codeEditingEnabled']);
    }

    public function testPostFieldsAreSharedWithTheMatchingEditorBlock(): void
    {
        $rules = [[['param' => 'post_type', 'operator' => '==', 'value' => 'mod-table']]];
        $group = ModuleBlockEditor::addLocations(['location' => $rules]);
        self::assertSame($rules[0], $group['location'][0]);
        self::assertSame('acf/mod-table', $group['location'][1][0]['value']);
    }
}
