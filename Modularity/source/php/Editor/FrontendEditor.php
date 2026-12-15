<?php

declare(strict_types=1);

namespace Modularity\Editor;

use Modularity\Editor;
use Modularity\Helper\Post;
use Modularity\Helper\Wp;
use Modularity\ModuleManager;

final class FrontendEditor
{
    private const ACTION = 'modularity_frontend';
    private const MODULES = 'modularity-modules';
    private const OPTIONS = 'modularity-sidebar-options';

    public function __construct(private Editor $editor)
    {
        add_action('wp_ajax_' . self::ACTION, [$this, 'request']);
        if (($_GET['frontend-edit'] ?? '') === 'true') {
            add_action('wp', [$this, 'preview'], 20);
        }
    }

    public static function canEdit(int $id): bool
    {
        return $id > 0 && current_user_can('edit_posts') && current_user_can('edit_modules')
            && current_user_can('edit_post', $id);
    }

    public static function url(int $id): ?string
    {
        if (!ModuleEditors::enabled(ModuleEditors::FRONTEND) || !self::canEdit($id)) {
            return null;
        }
        $url = get_permalink($id);
        return $url ? add_query_arg('frontend-edit', 'true', $url) : null;
    }

    public static function ownerId(): int
    {
        global $wp_query;
        if (is_feed() || !empty($wp_query->query['modularity_template'])) {
            return 0;
        }

        // A page can supply the content and placements of a post type archive.
        $owner = is_post_type_archive() || is_home()
            ? Editor::pageForPostTypeTranscribe(Wp::getArchiveSlug())
            : (is_singular() ? get_queried_object_id() : 0);
        return is_numeric($owner) && $owner && !post_password_required((int) $owner) ? (int) $owner : 0;
    }

    public function preview(): void
    {
        global $wp_registered_sidebars;
        $id = self::ownerId();
        if (!$id) {
            return;
        }
        nocache_headers();
        if (!self::canEdit($id)) {
            add_action('wp_footer', static function () use ($id) {
                $url = add_query_arg('frontend-edit', 'true', get_permalink($id));
                echo '<aside style="position:fixed;bottom:16px;left:50%;transform:translateX(-50%);z-index:99990;background:#17243d;color:white;padding:12px 20px;border-radius:12px">';
                if (is_user_logged_in()) {
                    esc_html_e('You do not have permission to edit this page.', 'municipio');
                } else {
                    printf('<a style="color:white" href="%s">%s</a>', esc_url(wp_login_url($url)),
                        esc_html__('Sign in to edit modules', 'municipio'));
                }
                echo '</aside>';
            });
            return;
        }
        $previous = Editor::$isEditing;
        $active = $this->editor->getActiveAreas(Post::getPostTemplate($id));
        Editor::$isEditing = $previous;
        $areas = array_intersect_key($wp_registered_sidebars, array_flip((array) $active));
        // The frontend intersects these enabled areas with the slots declared by the rendered template.
        add_action('wp_enqueue_scripts', function () use ($id, $areas) {
            $handle = 'modularity-frontend-editor';
            $css = 'source/css/frontend-editor.css';
            $js = 'source/js/frontend-editor.js';
            wp_enqueue_style($handle, MODULARITY_URL . $css, ['dashicons'], filemtime(MODULARITY_PATH . $css));
            wp_enqueue_script($handle, MODULARITY_URL . $js, ['wp-i18n'], filemtime(MODULARITY_PATH . $js), true);
            wp_set_script_translations($handle, 'municipio', get_template_directory() . '/languages');
            wp_localize_script($handle, 'modularityFrontend', $this->config($id, $areas));
        }, 960);
    }

    private function types(): array
    {
        $types = [];
        foreach (array_diff(ModuleManager::$enabled, ModuleManager::$deprecated) as $type) {
            if (!isset(ModuleManager::$available[$type])
                || get_post_type_object($type)?->rest_controller_class !== ModuleRestController::class) {
                continue;
            }
            $data = apply_filters('Modularity/Editor/SidebarIncompability', ModuleManager::$available[$type], $type);
            $types[$type] = [
                'label' => $data['labels']['name'],
                'exclude' => array_values((array) ($data['sidebar_incompability'] ?? [])),
                'create' => current_user_can(get_post_type_object($type)->cap->create_posts) && current_user_can('publish_modules'),
            ];
        }
        return $types;
    }

    private function config(int $id, array $areas): array
    {
        $modules = get_post_meta($id, self::MODULES, true) ?: [];
        $options = get_post_meta($id, self::OPTIONS, true) ?: [];
        $sidebars = [];
        foreach ($areas as $key => $area) {
            $items = [];
            foreach ($modules[$key] ?? [] as $row) {
                $post = !empty($row['postid']) ? get_post((int) $row['postid']) : null;
                $read = $post && isset(ModuleManager::$available[$post->post_type]) && current_user_can('read_post', $post->ID);
                $items[] = [
                    'id' => $read ? $post->ID : 0,
                    'type' => $read ? $post->post_type : '',
                    'title' => $read ? $post->post_title : __('Unavailable module', 'municipio'),
                    'edit' => $read && current_user_can('edit_post', $post->ID),
                    'hidden' => !empty($row['hidden']) && $row['hidden'] !== 'false',
                    'width' => $row['columnWidth'] ?? '',
                ];
            }
            $sidebars[$key] = [
                'name' => $area['name'],
                'nonce' => wp_create_nonce(self::ACTION . ":$id:$key"),
                'items' => $items,
                'before' => ($options[$key]['hook'] ?? '') === 'before',
                'hideWidgets' => ($options[$key]['hide_widgets'] ?? '') === 'true',
            ];
        }
        $types = $this->types();
        foreach ($types as $key => $type) {
            $icon = ModuleManager::$available[$key]['menu_icon'] ?? '';
            if (str_starts_with($icon, '<svg')) {
                $icon = 'data:image/svg+xml;base64,' . base64_encode($icon);
            }
            if (str_starts_with($icon, 'data:image/svg+xml;base64,')) {
                $types[$key]['icon'] = $icon;
            }
        }

        return [
            'page' => $id,
            'action' => self::ACTION,
            'admin' => admin_url(),
            'exit' => get_permalink($id),
            'areas' => $sidebars,
            'types' => $types,
            'widths' => Editor::widthOptions(),
            'version' => hash('sha256', serialize([$modules, $options])),
        ];
    }

    public function request(): void
    {
        $id = absint($_POST['page'] ?? 0);
        $area = sanitize_key($_POST['area'] ?? '');
        if (!self::canEdit($id) || !check_ajax_referer(self::ACTION . ":$id:$area", 'nonce', false)) {
            wp_send_json_error(__('Reload the page to continue editing.', 'municipio'), 403);
        }
        $op = sanitize_key($_POST['op'] ?? '');
        $types = array_filter($this->types(), static fn($type) => !in_array($area, $type['exclude'], true));
        if ($op === 'search') {
            $this->search(array_keys($types));
        }

        $modules = get_post_meta($id, self::MODULES, true) ?: [];
        $options = get_post_meta($id, self::OPTIONS, true) ?: [];
        if (($_POST['version'] ?? '') !== hash('sha256', serialize([$modules, $options]))) {
            wp_send_json_error(__('The layout changed. Reload before editing again.', 'municipio'), 409);
        }

        $value = sanitize_text_field(wp_unslash($_POST['value'] ?? ''));
        if ($op === 'widgets') {
            $key = self::OPTIONS;
            $previous = $options;
            $updated = $this->toggleWidgets($options, $area, $value);
        } else {
            $key = self::MODULES;
            $previous = $modules;
            $updated = $this->changePlacement($modules, $id, $area, $types, $op, $value);
        }

        if ($previous !== $updated && !update_post_meta($id, $key, wp_slash($updated), $previous)) {
            wp_send_json_error(__('Could not save. Reload and try again.', 'municipio'), 409);
        }
        wp_send_json_success();
    }

    private function toggleWidgets(array $options, string $area, string $value): array
    {
        if ($value === 'hook') {
            $options[$area]['hook'] = ($options[$area]['hook'] ?? '') === 'before' ? 'after' : 'before';
        } elseif ($value === 'hide_widgets') {
            if (($options[$area]['hide_widgets'] ?? '') === 'true') {
                unset($options[$area]['hide_widgets']);
            } else {
                $options[$area]['hide_widgets'] = 'true';
            }
        } else {
            wp_send_json_error(__('Unknown widget setting.', 'municipio'), 400);
        }
        return $options;
    }

    private function changePlacement(array $modules, int $id, string $area, array $types, string $op, string $value): array
    {
        if ($op === 'add') {
            $module = absint($value) ? get_post(absint($value)) : null;
            if (!$module || !isset($types[$module->post_type]) || !in_array($module->post_status, ['publish', 'private'], true)
                || !current_user_can('read_post', $module->ID)) {
                wp_send_json_error(__('Publish the module before adding it.', 'municipio'), 400);
            }
            $modules[$area][wp_generate_uuid4()] = [
                'postid' => $module->ID, 'name' => $module->post_type, 'hidden' => false, 'columnWidth' => '',
            ];
            return $modules;
        }

        // A shared module can occur more than once. Address the placement in the verified layout.
        $rows = $modules[$area] ?? [];
        $keys = array_keys($rows);
        $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
        $key = $index === false ? null : ($keys[$index] ?? null);
        if ($key === null) {
            wp_send_json_error(__('Unknown placement.', 'municipio'), 400);
        }
        $row = $rows[$key];
        $target = sanitize_key($value);
        $other = $keys[$index + ($op === 'up' ? -1 : 1)] ?? null;
        if ($op === 'move' && $target !== $area && isset($types[$row['name']])
            && !in_array($target, $types[$row['name']]['exclude'], true)
            && wp_verify_nonce($_POST['targetNonce'] ?? '', self::ACTION . ":$id:$target")) {
            $modules[$target][wp_generate_uuid4()] = $row;
            unset($rows[$key]);
        } elseif ($op === 'remove') {
            unset($rows[$key]);
        } elseif ($op === 'visibility') {
            $rows[$key]['hidden'] = empty($row['hidden']) || $row['hidden'] === 'false';
        } elseif ($op === 'width' && ($value === '' || isset(Editor::widthOptions()[$value]))) {
            $rows[$key]['columnWidth'] = $value;
        } elseif (in_array($op, ['up', 'down'], true) && $other !== null) {
            [$rows[$key], $rows[$other]] = [$rows[$other], $row];
        } else {
            wp_send_json_error(__('Unsupported layout change.', 'municipio'), 400);
        }
        $modules[$area] = $rows;
        return $modules;
    }

    private function search(array $types): void
    {
        if (!$types) {
            wp_send_json_success(['items' => [], 'pages' => 0]);
        }
        $query = new \WP_Query([
            'post_type' => $types, 'post_status' => ['publish', 'private'], 'perm' => 'readable',
            's' => sanitize_text_field(wp_unslash($_POST['term'] ?? '')),
            'posts_per_page' => 20, 'paged' => max(1, absint($_POST['paged'] ?? 1)),
            'orderby' => ['modified' => 'DESC', 'ID' => 'DESC'],
        ]);
        $results = [];
        foreach ($query->posts as $post) {
            if (current_user_can('read_post', $post->ID)) {
                $results[] = ['id' => $post->ID, 'title' => $post->post_title, 'type' => $post->post_type];
            }
        }
        wp_send_json_success(['items' => $results, 'pages' => $query->max_num_pages]);
    }
}
