<?php

declare(strict_types=1);

namespace Modularity\Module\Text;

use Modularity\Helper\WpService;

class Text extends \Modularity\Module
{
    public $slug = 'text';
    public $supports = ['editor'];

    public function init()
    {
        $this->nameSingular = __('Text', 'municipio');
        $this->namePlural = __('Texts', 'municipio');
        $this->description = __('Outputs text', 'municipio');
    }

    public function data(): array
    {
        $data = $this->getFields() ?? [];

        // Reusable modules receive their rendered inner blocks from ModulePlacement.
        if ($this->mode === 'module') {
            return $data;
        }

        $data['ID'] ??= uniqid();
        return $this->withBody($data, ($data['post_content'] ?? '') ?: ($data['content'] ?? ''));
    }

    public function withBody(array $data, string $content): array
    {
        foreach (['Modularity/Display/SanitizeContent', 'the_content'] as $filter) {
            $content = WpService::get()->applyFilters($filter, $content);
        }
        $data['postContent'] = $content;
        $data['hasHeadingsInContent'] = preg_match('/<h[1-6]/', $content);
        return $data;
    }

    public function template()
    {
        if (!isset($this->data['hide_box_frame']) || !$this->data['hide_box_frame']) {
            return 'box.blade.php';
        }
        return 'article.blade.php';
    }

    /**
     * Available "magic" methods for modules:
     * init()            What to do on initialization
     * data()            Use to send data to view (return array)
     * style()           Enqueue style only when module is used on page
     * script            Enqueue script only when module is used on page
     * adminEnqueue()    Enqueue scripts for the module edit/add page in admin
     * template()        Return the view template (blade) the module should use when displayed
     */
}
