<?php

declare(strict_types=1);

namespace Modularity\Editor;

use Modularity\ModuleBlockContent;
use Modularity\ModuleManager;
use Modularity\ModulePlacement;

/** One locked block per reusable module post. */
final class ModuleBlockEditor
{
    private string $block;
    private const PREVIEW_PADDING = 24;
    private const HIDE = 'modularity-module-hide-title';
    private const HIDE_FIELD = 'field_modularity_editor_hide';

    public function __construct(private string $type)
    {
        $this->block = ModuleBlockContent::blockName($type);
    }

    private function templateLock(): string
    {
        // 'all' validates every descendant against a fixed template. Text has
        // variable children, but its single root cannot be inserted or removed.
        return $this->type === 'mod-text' ? 'insert' : 'all';
    }

    public function configure(array $args): array
    {
        $args['supports'] = array_unique([...$args['supports'], 'editor']);
        $args['show_in_rest'] = true;
        $args['rest_controller_class'] = ModuleRestController::class;
        $args['template'] = [[$this->block, ModuleBlockContent::usesAcf($this->type) ? ['mode' => 'preview'] : []]];
        $args['template_lock'] = $this->templateLock();

        add_filter("rest_prepare_{$this->type}", [$this, 'prepare'], 10, 3);
        add_filter("rest_pre_insert_{$this->type}", [$this, 'validate']);
        add_filter('use_block_editor_for_post', [$this, 'canEdit'], 10, 2);
        add_filter('block_editor_settings_all', [$this, 'settings'], 100, 2);
        add_action('acf/add_meta_boxes', [$this, 'removeDuplicateFields'], 10, 3);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue']);
        return $args;
    }

    public static function registerBlock(string $type, array $settings): void
    {
        // Separate registration keeps ordinary page blocks repeatable and editable.
        $settings['name'] = $type;
        $settings['post_types'] = [$type];
        $settings['mode'] = 'preview';
        $settings['use_post_meta'] = true;
        $settings['parent'] = ['core/post-content'];
        $settings['supports'] = [
            'jsx' => $type === 'mod-text',
            'mode' => false, 'multiple' => false, 'inserter' => false,
            'align' => false, 'html' => false, 'customClassName' => false,
        ];
        // ACF registers its own WordPress callback after processing the ACF settings.
        $callback = static function (array $args, string $name) use ($type): array {
            if ($name === 'acf/' . $type) {
                $args['render_callback'] = [ModulePlacement::class, 'renderCallback'];
            }
            return $args;
        };
        add_filter('register_block_type_args', $callback, 10, 2);
        try {
            acf_register_block_type($settings);
        } finally {
            remove_filter('register_block_type_args', $callback);
        }
    }

    /**
     * ACF v3 clears its value store between the sidebar form and preview. On
     * first AJAX load, repeaters are already expanded, not flat post metadata.
     * Restore the same entries as acf_add_block_meta_values() for this block only.
     */
    public static function restorePreviewValues(array $block): void
    {
        $id = $block['id'];
        if (!acf_get_data($id . '_loaded_meta_values')) {
            return;
        }

        $store = acf_get_store('values');
        foreach ($block['data'] as $name => $value) {
            if (isset($block['data']['_' . $name])) {
                $store->set($id . ':' . $name, $value);
            }
        }
    }

    public static function addLocations(array $group): array
    {
        foreach ($group['location'] as $rules) {
            // Do not turn conditional field groups into unconditional editor fields.
            if (count($rules) !== 1) {
                continue;
            }
            foreach ($rules as $rule) {
                if ($rule['param'] === 'post_type' && $rule['operator'] === '==' && str_starts_with($rule['value'], 'mod-')) {
                    $group['location'][] = [[
                        'param' => 'block', 'operator' => '==', 'value' => 'acf/' . $rule['value'],
                    ]];
                }
            }
        }
        return $group;
    }

    public static function registerFields(): void
    {
        $locations = [];
        foreach (ModuleManager::$enabled as $type) {
            if (ModuleBlockContent::usesAcf($type) && get_post_type_object($type)?->rest_controller_class === ModuleRestController::class) {
                $locations[] = [['param' => 'block', 'operator' => '==', 'value' => 'acf/' . $type]];
            }
        }
        if (!$locations) {
            return;
        }
        acf_add_local_field_group([
            'key' => 'group_module_editor_title',
            'title' => __('Display', 'municipio'),
            'fields' => [[
                'key' => self::HIDE_FIELD, 'name' => self::HIDE,
                'label' => __('Hide title', 'municipio'), 'type' => 'true_false',
            ]],
            'location' => $locations,
        ]);
        add_filter('acf/load_value/key=' . self::HIDE_FIELD, static function ($value, $id) {
            if (is_numeric($id) && !metadata_exists('post', $id, self::HIDE)) {
                return ModuleManager::$moduleSettings[get_post_type($id)]['hide_title'] ?? false;
            }
            return $value;
        }, 10, 2);
    }

    public function canEdit(bool $enabled, $post): bool
    {
        return $post->post_type === $this->type
            ? ModuleBlockContent::upgrade($this->type, $post->post_content) !== null
            : $enabled;
    }

    /** Legacy posts transition on the first explicit save, even before the Municipio upgrade. */
    public function prepare($response, $post, $request)
    {
        if ($request['context'] === 'edit' && isset($response->data['content']['raw'])) {
            $content = ModuleBlockContent::upgrade($this->type, $post->post_content);
            if ($content !== null) {
                $response->data['content']['raw'] = $content;
            }
        }
        return $response;
    }

    public function validate($post)
    {
        if (!is_wp_error($post) && isset($post->post_content)
            && !ModuleBlockContent::matches($this->type, parse_blocks(trim($post->post_content)))) {
            return new \WP_Error('invalid_module', __('Expected one matching module.', 'municipio'), ['status' => 400]);
        }
        return $post;
    }

    private function previewWidth(): ?int
    {
        if (($_GET['is_thickbox'] ?? '') !== 'true') {
            return null;
        }
        return filter_var($_GET['modularity_preview_width'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 16384],
        ]) ?: null;
    }

    private function isFullWidthHero(): bool
    {
        return $this->type === 'mod-hero' && $this->previewWidth() !== null
            && ($_GET['modularity_full_width'] ?? '') === '1';
    }

    public function settings(array $settings, $context): array
    {
        if (($context->post->post_type ?? '') === $this->type) {
            $settings['modularityBlockName'] = $this->block;
            if (!empty($context->post->ID) && $context->post->post_status !== 'auto-draft') {
                $settings['modularityUsageWarning'] = ModuleManager::sharedModuleWarning($context->post->ID);
            }
            $settings['allowedBlockTypes'] = $this->type === 'mod-text'
                ? [$this->block, ...ModuleBlockContent::TEXT_BLOCKS]
                : [$this->block];
            $settings['canLockBlocks'] = false;
            $settings['codeEditingEnabled'] = false;
            $settings['templateLock'] = $this->templateLock();
            // The inspector edits the post title. Let the module template decide
            // where and whether it appears in the preview, including iframe mode.
            $padding = $this->isFullWidthHero() ? '0' : self::PREVIEW_PADDING . 'px';
            $settings['styles'][] = [
                'css' => '.editor-visual-editor__post-title-wrapper {
                    display: none;
                }
                .is-root-container.block-editor-block-list__layout {
                    box-sizing: border-box;
                    padding: ' . $padding . ';
                }
                .is-root-container.block-editor-block-list__layout > .wp-block {
                    width: 100%;
                    max-width: none;
                    box-sizing: border-box;
                }',
            ];
        }
        return $settings;
    }

    public function removeDuplicateFields($type, $post, $groups): void
    {
        if ($type === $this->type && ModuleBlockContent::usesAcf($type) && $this->canEdit(true, $post)) {
            $shared = array_column(acf_get_field_groups(['block' => $this->block]), 'key');
            foreach ($groups as $group) {
                if (in_array($group['key'], $shared, true)) {
                    remove_meta_box('acf-' . $group['key'], $type, $group['position']);
                }
            }
        }
    }

    public function enqueue(): void
    {
        if (get_current_screen()->post_type === $this->type) {
            wp_enqueue_style('modularity-module-editor', MODULARITY_URL . 'source/css/module-block-editor.css',
                ['wp-edit-post'], filemtime(MODULARITY_PATH . 'source/css/module-block-editor.css'));
            if (isset($_GET['is_thickbox']) && $_GET['is_thickbox'] === 'true') {
                $width = $this->previewWidth();
                if ($width) {
                    // Leave the full measured column available inside the canvas gutters.
                    $canvasWidth = $this->isFullWidthHero() ? $width : $width + 2 * self::PREVIEW_PADDING;
                    wp_add_inline_style('modularity-module-editor', "
                        body.modularity-embedded-editor { --modularity-preview-width: {$canvasWidth}px; }
                        @container modularity-preview (width > {$canvasWidth}px) {
                            .block-editor-iframe__scale-container:not(.is-zoomed-out) {
                                border-radius: 8px;
                                contain: paint;
                                corner-shape: squircle;
                            }
                        }
                    ");
                }
                add_filter('admin_body_class', static fn($classes) => $classes . ' modularity-embedded-editor '
                    . ($width ? 'modularity-sized-preview ' : ''));
            }
            wp_enqueue_script('modularity-module-editor', MODULARITY_URL . 'source/js/module-block-editor.js',
                ['wp-dom-ready', 'wp-data', 'wp-edit-post', 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n'], filemtime(MODULARITY_PATH . 'source/js/module-block-editor.js'), true);
        }
    }
}
