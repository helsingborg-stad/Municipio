<?php

namespace Municipio\Content;

use Municipio\Content\Taxonomy\PostTypeTaxonomiesTab;
use Municipio\Content\Taxonomy\TaxonomyDefinitions;
use Municipio\Helper\AcfService;
use Municipio\Helper\WpService;

class CustomTaxonomy
{
    public function __construct()
    {
        //Registration of Custom Post Types
        add_action('init', array($this, 'registerTaxonomy'));

        //Sanitize permalinks
        add_filter('acf/update_value/key=field_56c5e580621be', function ($value, $post_id, $field) {
            return sanitize_title($value, $value);
        }, 10, 3);

        (new PostTypeTaxonomiesTab(
            new TaxonomyDefinitions(WpService::get(), AcfService::get()),
            WpService::get()
        ))->addHooks();
    }

    /**
     * Registers taxonomy
     * @return void
     */
    public function registerTaxonomy()
    {
        $type_definitions = self::getTypeDefinitions();

        foreach ($type_definitions as $type_definition_key => $type_definition) {
            $rewrite = !empty($type_definition['slug'])
            ? ['slug' => $type_definition['slug']]
            : [];

            register_taxonomy(
                sanitize_title($type_definition['label']),
                $type_definition['connected_post_types'],
                array(
                    'label'             => $type_definition['label'],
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
