<?php

namespace Municipio\Content;

use Municipio\Content\Taxonomy\PostTypeTaxonomiesTab;
use Municipio\Content\Taxonomy\TaxonomyDefinitions;
use Municipio\Helper\AcfService;
use Municipio\Helper\WpService;

class CustomTaxonomy
{
    private TaxonomyDefinitions $taxonomies;

    public function __construct()
    {
        //Registration of Custom Post Types
        add_action('init', array($this, 'registerTaxonomy'));

        //Sanitize permalinks
        add_filter('acf/update_value/key=field_56c5e580621be', function ($value, $post_id, $field) {
            return sanitize_title($value, $value);
        }, 10, 3);

        $this->taxonomies = new TaxonomyDefinitions(WpService::get(), AcfService::get());

        (new PostTypeTaxonomiesTab($this->taxonomies, WpService::get()))->addHooks();
    }

    /**
     * Registers taxonomy
     * @return void
     */
    public function registerTaxonomy()
    {
        foreach ($this->taxonomies->getAll() as $taxonomy => $type_definition) {
            $rewrite = !empty($type_definition['slug'])
            ? ['slug' => $type_definition['slug']]
            : [];

            register_taxonomy(
                $taxonomy,
                $type_definition['connected_post_types'],
                array(
                    'label'             => TaxonomyDefinitions::getDisplayName($type_definition),
                    'rewrite'           => $rewrite,
                    'hierarchical'      => (bool) $type_definition['hierarchical'],
                    'show_admin_column' => (bool) $type_definition['show_ui'],
                    'show_ui'           => (bool) $type_definition['show_ui'],
                    'public'            => (bool) $type_definition['public']
                )
            );
        }
    }

    public static function getTypeDefinitions(): array
    {
        $typeDefinitions = [];

        if (function_exists('get_field')) {
            $typeDefinitions = get_field('avabile_dynamic_taxonomies', 'option');
        }

        return is_array($typeDefinitions) ? $typeDefinitions : [];
    }
}
