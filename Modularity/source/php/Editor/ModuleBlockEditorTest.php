<?php

declare(strict_types=1);

namespace Modularity\Editor;

use Modularity\ModuleBlockContent;
use PHPUnit\Framework\TestCase;

function acf_get_data(string $key): bool
{
    return $key === 'block_initial_loaded_meta_values';
}

function acf_get_store(string $name): object
{
    return ModuleBlockEditorTest::$store;
}

final class ModuleBlockEditorTest extends TestCase
{
    public static object $store;

    public function testInitialPreviewRestoresExpandedRowsWithoutReplacingEdits(): void
    {
        self::$store = new class {
            public array $values = [];
            public function set(string $key, mixed $value): void
            {
                $this->values[$key] = $value;
            }
        };
        $rows = [['field_title' => 'First'], ['field_title' => 'Second']];
        $data = ['manual_inputs' => $rows, '_manual_inputs' => 'field_rows', 'extra' => 'ignored'];
        ModuleBlockEditor::restorePreviewValues(['id' => 'block_initial', 'data' => $data]);
        ModuleBlockEditor::restorePreviewValues(['id' => 'block_edited', 'data' => $data]);
        self::assertSame(['block_initial:manual_inputs' => $rows], self::$store->values);
    }

    public function testOnlyOneMatchingBlockCanBeSaved(): void
    {
        $block = [
            'blockName' => 'acf/mod-image',
            'innerHTML' => '',
            'innerBlocks' => [],
            'attrs' => ['data' => ['field_image' => 123]],
        ];
        self::assertTrue(ModuleBlockContent::matches('mod-image', [$block]));
        self::assertFalse(ModuleBlockContent::matches('mod-image', []));
        self::assertFalse(ModuleBlockContent::matches('mod-image', [$block, $block]));
        self::assertFalse(ModuleBlockContent::matches('mod-image', [['blockName' => 'acf/mod-text'] + $block]));
        self::assertFalse(ModuleBlockContent::matches('mod-image', [['innerBlocks' => [$block]] + $block]));
        self::assertFalse(ModuleBlockContent::matches('mod-image', [['innerHTML' => 'extra'] + $block]));
        self::assertTrue(ModuleBlockContent::matches('mod-image', [['attrs' => []] + $block]));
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

    public function testFullWidthHeroFillsTheCanvasWithoutChangingSidebarHeroes(): void
    {
        $original = $_GET;
        try {
            $_GET = ['is_thickbox' => 'true', 'modularity_preview_width' => '1920', 'modularity_full_width' => '1'];
            $editor = new ModuleBlockEditor('mod-hero');
            $context = (object) ['post' => (object) ['post_type' => 'mod-hero']];
            $css = $editor->settings([], $context)['styles'][0]['css'];
            self::assertStringContainsString('padding: 0;', $css);
            self::assertStringContainsString('max-width: none;', $css);
            unset($_GET['modularity_full_width']);
            self::assertStringContainsString('padding: 24px;', $editor->settings([], $context)['styles'][0]['css']);
        } finally {
            $_GET = $original;
        }
    }

    public function testNarrowSidebarRetainsPaddingInsideThePreview(): void
    {
        $original = $_GET;
        try {
            $_GET = ['is_thickbox' => 'true', 'modularity_preview_width' => '320'];
            $editor = new ModuleBlockEditor('mod-notice');
            $settings = $editor->settings([], (object) ['post' => (object) ['post_type' => 'mod-notice']]);
            self::assertStringContainsString('padding: 24px;', $settings['styles'][0]['css']);
        } finally {
            $_GET = $original;
        }
    }

    public function testContactBannerKeepsItsOwnHeadingWithoutTheExtraEditorTitle(): void
    {
        $editor = new ModuleBlockEditor('mod-contact-banner');
        $context = (object) ['post' => (object) ['post_type' => 'mod-contact-banner']];
        $settings = $editor->settings([], $context);
        self::assertMatchesRegularExpression(
            '/\.editor-visual-editor__post-title-wrapper\s*\{\s*display: none;/',
            $settings['styles'][0]['css'],
        );
        $context->post->post_type = 'page';
        self::assertSame([], $editor->settings([], $context));
    }

    public function testPostsListUsesOnlyTheNativeBlock(): void
    {
        $type = 'mod-posts-list';
        $settings = (new ModuleBlockEditor($type))->settings([], (object) ['post' => (object) ['post_type' => $type]]);
        self::assertSame(['municipio/posts-list-block'], $settings['allowedBlockTypes']);
        self::assertSame('all', $settings['templateLock']);
        self::assertFalse(ModuleBlockContent::usesAcf($type));
        $block = ['blockName' => 'municipio/posts-list-block', 'innerBlocks' => [], 'innerHTML' => ''];
        self::assertTrue(ModuleBlockContent::matches($type, [$block]));
        self::assertFalse(ModuleBlockContent::matches($type, [$block, $block]));
        self::assertFalse(ModuleBlockContent::matches('mod-posts', [$block]));
    }

    public function testTextAllowsRichTextWithinOneLockedRoot(): void
    {
        $editor = new ModuleBlockEditor('mod-text');
        $settings = $editor->settings([], (object) ['post' => (object) ['post_type' => 'mod-text']]);
        self::assertSame('insert', $settings['templateLock']);
        self::assertContains('core/paragraph', $settings['allowedBlockTypes']);
        self::assertNotContains('acf/mod-image', $settings['allowedBlockTypes']);

        $item = ['blockName' => 'core/list-item', 'innerBlocks' => []];
        $text = ['blockName' => 'acf/mod-text', 'innerHTML' => '', 'innerBlocks' => [
            ['blockName' => 'core/heading', 'innerBlocks' => []],
            ['blockName' => 'core/list', 'innerBlocks' => [$item]],
        ]];
        self::assertTrue(ModuleBlockContent::matches('mod-text', [$text]));
        self::assertFalse(ModuleBlockContent::matches('mod-text', [$text, $text]));
        $text['innerBlocks'][1]['innerBlocks'][] = ['blockName' => 'acf/mod-image', 'innerBlocks' => []];
        self::assertFalse(ModuleBlockContent::matches('mod-text', [$text]));
    }

    public function testPostFieldsAreSharedWithTheMatchingEditorBlock(): void
    {
        $rules = [[['param' => 'post_type', 'operator' => '==', 'value' => 'mod-table']]];
        $group = ModuleBlockEditor::addLocations(['location' => $rules]);
        self::assertSame($rules[0], $group['location'][0]);
        self::assertSame('acf/mod-table', $group['location'][1][0]['value']);
    }
}
