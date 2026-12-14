<?php

declare(strict_types=1);

namespace Modularity\Editor;

use Modularity\ModuleManager;

/**
 * Present a module post as one ACF block in edit-context REST responses.
 * The virtual block never becomes part of the module's frontend content.
 */
final class ModuleBlockEditor
{
    private string $block;
    private \WeakMap $pending;
    private const HIDE = 'modularity-module-hide-title';
    private const BODY_FIELD = 'field_modularity_editor_body';
    private const HIDE_FIELD = 'field_modularity_editor_hide';

    public function __construct(private string $type)
    {
        $this->block = 'acf/' . $type;
        $this->pending = new \WeakMap();
    }

    public function configure(array $args): array
    {
        $args['supports'] = array_unique([...$args['supports'], 'editor']);
        $args['show_in_rest'] = true;
        $args['rest_controller_class'] = ModuleRestController::class;
        $args['template'] = [[$this->block, ['mode' => 'preview']]];
        $args['template_lock'] = 'all';

        add_filter("rest_prepare_{$this->type}", [$this, 'prepare'], 10, 3);
        add_filter("rest_pre_insert_{$this->type}", [$this, 'validate'], 10, 2);
        add_action("rest_insert_{$this->type}", [$this, 'save'], 10, 2);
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
        $settings['supports'] = [
            'mode' => false, 'multiple' => false, 'inserter' => false,
            'align' => false, 'html' => false, 'customClassName' => false,
        ];
        acf_register_block_type($settings);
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
            if (get_post_type_object($type)?->rest_controller_class === ModuleRestController::class) {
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
        acf_add_local_field_group([
            'key' => 'group_module_editor_body',
            'title' => __('Text', 'municipio'),
            'fields' => [[
                'key' => self::BODY_FIELD, 'name' => 'post_content',
                'label' => __('Content', 'municipio'), 'type' => 'wysiwyg',
            ]],
            'location' => [[['param' => 'block', 'operator' => '==', 'value' => 'acf/mod-text']]],
        ]);
    }

    public function prepare($response, $post, $request)
    {
        if ($request['context'] !== 'edit' || !isset($response->data['content'])) {
            return $response;
        }

        $data = [];
        foreach (acf_get_block_fields(['name' => $this->block]) as $field) {
            $value = acf_get_value($post->ID, $field);
            if ($field['key'] === self::BODY_FIELD) {
                $value = $post->post_content;
            } elseif ($field['key'] === self::HIDE_FIELD && !metadata_exists('post', $post->ID, self::HIDE)) {
                $value = ModuleManager::$moduleSettings[$this->type]['hide_title'] ?? false;
            }
            if ($value !== null) {
                $data[$field['key']] = $value;
            }
        }
        $response->data['content']['raw'] = get_comment_delimited_block_content($this->block, [
            'name' => $this->block, 'mode' => 'preview', 'data' => $data,
        ], '');
        return $response;
    }

    public function validate($post, $request)
    {
        if (is_wp_error($post) || !isset($post->post_content)) {
            return $post;
        }
        $blocks = parse_blocks(trim($post->post_content));
        if (!$this->isValidTemplate($blocks)) {
            return new \WP_Error('invalid_module', __('Expected one matching module.', 'municipio'), ['status' => 400]);
        }

        $values = acf_filter_block_meta_values($this->block, $blocks[0]['attrs']['data'], $post->ID ?? 0);
        // Keep classic content intact when only settings change.
        unset($post->post_content);
        if ($this->type === 'mod-text' && isset($values[self::BODY_FIELD])) {
            $post->post_content = (string) $values[self::BODY_FIELD];
            unset($values[self::BODY_FIELD]);
        }
        $this->pending[$request] = $values;
        return $post;
    }

    public function isValidTemplate(array $blocks): bool
    {
        return count($blocks) === 1
            && $blocks[0]['blockName'] === $this->block
            && trim($blocks[0]['innerHTML']) === ''
            && !$blocks[0]['innerBlocks']
            && is_array($blocks[0]['attrs']['data'] ?? null);
    }

    public function save($post, $request): void
    {
        $values = $this->pending[$request] ?? [];
        unset($this->pending[$request]);
        if ($values) {
            acf_discard_uploaded_field_values();
            acf_save_post($post->ID, $values);
        }
    }

    public function settings(array $settings, $context): array
    {
        if (($context->post->post_type ?? '') === $this->type) {
            $settings['allowedBlockTypes'] = [$this->block];
            $settings['canLockBlocks'] = false;
            $settings['codeEditingEnabled'] = false;
            $settings['templateLock'] = 'all';
            // Gutenberg may render the preview in its own document.
            $settings['styles'][] = [
                'css' => '.is-root-container.block-editor-block-list__layout {
                    box-sizing: border-box;
                    padding: clamp(16px, 4vw, 40px);
                }',
            ];
        }
        return $settings;
    }

    public function removeDuplicateFields($type, $post, $groups): void
    {
        if ($type === $this->type) {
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
                add_filter('admin_body_class', static fn($classes) => $classes . ' modularity-embedded-editor ');
            }
            wp_enqueue_script('modularity-module-editor', MODULARITY_URL . 'source/js/module-block-editor.js',
                ['wp-dom-ready', 'wp-data', 'wp-edit-post', 'wp-hooks'], filemtime(MODULARITY_PATH . 'source/js/module-block-editor.js'), true);
        }
    }
}
