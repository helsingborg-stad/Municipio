<?php

declare(strict_types=1);

namespace Modularity\Editor;

/** Availability of the two layout editors, independent of the module post editor. */
final class ModuleEditors
{
    public const CLASSIC = 'classic-editor';
    public const FRONTEND = 'frontend-editor';

    public static function enabled(string $key): bool
    {
        $options = get_option('modularity-options');
        return ($options[$key] ?? 'on') === 'on';
    }

    public static function labels(): array
    {
        return [
            self::CLASSIC => __('Classic editor', 'municipio'),
            self::FRONTEND => __('Frontend editor', 'municipio'),
        ];
    }

    public static function preferredUrl(int|string $id): ?string
    {
        if (self::enabled(self::CLASSIC)) {
            return admin_url('options.php?page=modularity-editor&id=' . $id);
        }
        return is_numeric($id) ? FrontendEditor::url((int) $id) : null;
    }

    public static function adminBarNodes(?string $classicUrl, ?string $frontendUrl): array
    {
        $links = array_filter([self::CLASSIC => $classicUrl, self::FRONTEND => $frontendUrl]);
        if (!$links) {
            return [];
        }

        $parent = 'modularity_editor';
        $nodes = [[
            'id' => $parent,
            'title' => '<span class="ab-icon dashicons dashicons-block-default" aria-hidden="true"></span>'
                . __('Edit Modules', 'municipio'),
            'href' => count($links) === 1 ? reset($links) : false,
            'meta' => ['class' => 'modularity-editor-icon'],
        ]];
        if (count($links) > 1) {
            foreach (self::labels() as $key => $label) {
                $nodes[] = [
                    'id' => $parent . '-' . $key,
                    'parent' => $parent,
                    'title' => $label,
                    'href' => $links[$key],
                ];
            }
        }
        return $nodes;
    }
}
