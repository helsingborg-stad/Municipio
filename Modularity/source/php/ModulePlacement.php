<?php

declare(strict_types=1);

namespace Modularity;

use Modularity\Module\Text\Text;

/**
 * Trusted runtime context for a reusable module. Never resolve a post ID from
 * user-supplied block attributes or change the page's global WordPress post.
 */
final class ModulePlacement
{
    public function __construct(
        private Display $display,
        private Module $module,
    ) {}

    public function render(): string
    {
        $type = $this->module->post_type;
        $block = ModuleBlockContent::forRender($type, $this->module->data['post_content'] ?? '');
        if ($block === null) {
            return '';
        }
        if (!ModuleBlockContent::usesAcf($type)) {
            return render_block($block);
        }
        if (!acf_block_uses_post_meta(['name' => $block['blockName']])) {
            return '';
        }
        $block['modularityPlacement'] = $this;
        return render_block($block);
    }

    /** WordPress calls this after rendering the inner blocks. */
    public static function renderCallback(array $attributes, string $content, \WP_Block $block): string
    {
        $placement = $block->parsed_block['modularityPlacement'] ?? null;
        if (!$placement instanceof self) {
            return acf_render_block_callback($attributes, $content, $block);
        }

        $attributes['name'] = $block->name;
        $module = $placement->module;
        $context = ['postId' => $module->ID, 'postType' => $module->post_type] + $block->context;
        return acf_rendered_block($attributes, $content, false, $module->ID, $block, $context);
    }

    public function language(): string
    {
        return (string) get_post_meta($this->module->ID, 'lang', true);
    }

    public function renderView(string $content): string
    {
        if ($this->module instanceof Text) {
            $this->module->data = $this->module->withBody($this->module->data, $content);
        }

        $template = $this->module->template();
        if (!$template) {
            return '';
        }

        $view = Helper\Template::getModuleTemplate($template, $this->module, true);
        if (!$view) {
            throw new \LogicException('Template ' . $template . ' not found for module ' . get_class($this->module));
        }

        return (string) $this->display->renderView($view, $this->module->data);
    }
}
