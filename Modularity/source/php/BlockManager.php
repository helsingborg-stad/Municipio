<?php

declare(strict_types=1);

namespace Modularity;

use Modularity\Helper\Cache;
use Modularity\Helper\FragmentCache\BlockFragmentInput;
use Modularity\Helper\FragmentCache\FragmentStoreInterface;
use WpUtilService\WpUtilServiceInterface;

/*
 * Block manager class
 */
class BlockManager
{
    public $modules = [];
    public $classes = [];

    /**
     * Constructor
     */
    public function __construct(
        private WpUtilServiceInterface $wpUtilService,
        private ?FragmentStoreInterface $fragmentStore = null,
    ) {
        add_filter('block_categories_all', [$this, 'filterCategories'], 10, 2);
        add_filter('acf/load_field_group', [Editor\ModuleBlockEditor::class, 'addLocations'], 11);
        add_filter('acf/load_field_group', [$this, 'addLocationRule']);

        add_action('init', [$this, 'addBlockFieldGroup']);

        add_filter('acf/load_field_group', [$this, 'addLocationRulesToBlockGroup']);
        add_filter('allowed_block_types_all', [$this, 'filterBlockTypes']);

        add_filter('render_block', [$this, 'renderCustomGrid'], 10, 2);
        add_filter('render_block', [$this, 'renderAnchor'], 10, 2);
        add_filter('render_block', [$this, 'renderLanguageAttribute'], 1, 2);

        add_filter('render_block_data', [$this, 'blockDataPreRender'], 10, 2);

        add_filter('acf/register_block_type_args', [$this, 'blockTypeArgs'], 10, 1);

        add_filter('Modularity/Block/Settings', [$this, 'customBlockSettings'], 10, 3);
        add_filter('Modularity/Block/Data', [$this, 'customBlockData'], 10, 3);

        add_action('save_post', [$this, 'registerSaveBlockAction'], 10, 3);
    }

    /**
     * > When a post is saved, parse the post content and run the `Modularity/save_block` action for
     * each block.
     *
     * @param int post_id The post id of the post being saved
     * @param object post The post object
     * @param bool update Whether this is an existing post being updated or not.
     */
    public function registerSaveBlockAction(int $post_id, object $post)
    {
        $blocks = parse_blocks($post->post_content);

        if (is_iterable($blocks)) {
            foreach ($blocks as $block) {
                do_action('Modularity/save_block', $block, $post_id, $post);
            }
        }
    }

    /**
     * Add missing width to columns
     * @return array
     */
    public function blockDataPreRender($blockContent, $block)
    {
        if ($block['blockName'] === 'core/columns') {
            foreach ($block['innerBlocks'] as &$innerBlock) {
                if (!isset($innerBlock['attrs']['width'])) {
                    $innerBlock['attrs']['width'] = false;
                }
                if (!$innerBlock['attrs']['width']) {
                    //Calculate the missing width and format number to two decimal points
                    $width = 100 / count($block['innerBlocks']);
                    $width = (string) round($width, 0) . '%';
                    $innerBlock['attrs']['width'] = $width;
                }
            }
        }

        return $block;
    }

    /**
     * Render a custom grid around each column
     * @return string
     */
    public function renderCustomGrid($blockContent, array $block): string
    {
        if (!is_string($blockContent)) {
            return '';
        }

        $widths = [
            '100%' => 'o-grid-12@md',
            '75%' => 'o-grid-9@md',
            '66%' => 'o-grid-8@md',
            '50%' => 'o-grid-6@md',
            '33%' => 'o-grid-4@md',
            '25%' => 'o-grid-3@md',
        ];

        if ('core/column' === $block['blockName']) {
            $blockWidth = $widths[$block['attrs']['width'] ?? ''] ?? '';
            $blockContent = '<div class="' . $blockWidth . '">' . $blockContent . '</div>';
        }

        return $blockContent;
    }

    /**
     * If the block has a language attribute, and that language is not the same as the site or page
     * language, then add the language attribute to the block. If no matching id attribute is present on the block then wrap the block in a div with the language attribute.
     *
     * @param blockContent The content of the block.
     * @param array block The block object.
     *
     * @return string The block content with the language attribute added.
     */
    public function renderLanguageAttribute($blockContent, array $block): string
    {
        $metaLang = get_post_meta(get_the_ID() ?: 0, 'lang', true);
        $siteLanguage = strtolower(get_bloginfo('language'));
        $pageLanguage = is_string($metaLang) ? strtolower($metaLang) : $siteLanguage;
        $placement = $block['modularityPlacement'] ?? null;
        $language = $placement instanceof ModulePlacement
            ? $placement->language()
            : ($block['attrs']['data']['lang'] ?? '');
        $blockLanguage = $language ? strtolower($language) : $pageLanguage;

        if (!in_array($blockLanguage, [$siteLanguage, $pageLanguage]) && $blockLanguage != 'auto') {
            $blockContent = '<div lang="' . htmlspecialchars($blockLanguage, ENT_QUOTES, 'UTF-8') . '">' . $blockContent . '</div>';
        }

        return $blockContent;
    }

    /**
     * Updates the first HTML tag in block content to include a specified anchor ID.
     *
     * This method searches for the first HTML tag in the provided block content and either
     * adds or replaces the 'id' attribute with the value provided in the block's 'anchor' attribute.
     * If the first HTML tag already has an 'id' attribute, its value is replaced with the anchor ID.
     * If the 'id' attribute is not present, it is added with the anchor ID as its value.
     *
     * @param string $blockContent The HTML content of the block.
     * @param array $block The block array containing attributes, including the 'anchor' attribute.
     * @return string The modified block content with the updated 'id' attribute in the first HTML tag.
     */
    public function renderAnchor($blockContent, array $block): string
    {
        if (!empty($block['attrs']['anchor'])) {
            $pattern = '/(<[a-zA-Z0-9]+\s*)(id="[^"]*"|)(.*?>)/';
            $replacement = static function ($matches) use ($block) {
                $replacement = $matches[1];
                $replacement .= 'id="' . htmlspecialchars($block['attrs']['anchor'], ENT_QUOTES, 'UTF-8') . '"';
                if (!empty($matches[3])) {
                    $replacement .= $matches[3];
                }
                return $replacement;
            };

            // Perform the replacement
            $blockContent = preg_replace_callback($pattern, $replacement, $blockContent, 1);
        }

        return $blockContent;
    }

    /**
     * Filter out redundant block types except these.
     * @return array
     */
    public function filterBlockTypes($allowedBlocks)
    {
        $registeredBlocks = \WP_Block_Type_Registry::get_instance()->get_all_registered();

        foreach ($registeredBlocks as $type => $block) {
            $allowedCoreBlocks = [
                'core/columns',
                'core/freeform',
                'core/heading',
                'core/paragraph',
                'core/more',
                'core/list',
                'core/list-item',
                'core/shortcode',
                'core/block',
                'core/image',
            ];

            if (str_contains($type, 'core/') && !in_array($type, $allowedCoreBlocks)) {
                unset($registeredBlocks[$type]);
            }
        }

        return array_keys($registeredBlocks);
    }

    /**
     * Add a module category
     * @return array
     */
    public function filterCategories($categories, $post)
    {
        return array_merge($categories, [[
            'slug' => 'modules',
            'title' => __('Modules', 'municipio'),
        ]]);
    }

    /**
     * Creates the fragment cache for one rendered block.
     *
     * Requests with parameters that may change the markup render without the cache, see FragmentCacheRequestPolicy.
     *
     * @param int|null $postId The post the block is rendered on
     * @param array    $block  The block, as prepared by ACF
     * @param object   $module The module the block renders
     * @param bool     $isPreview Bypass fragment caching without changing the module’s own refresh interval.
     * @return Cache
     */
    private function createFragmentCache(?int $postId, array $block, object $module, bool $isPreview = false): Cache
    {
        return Cache::forRender(
            $postId,
            [BlockFragmentInput::fromBlock($block), $module->ID],
            $isPreview ? 0 : (int) ($module->cacheTtl ?? 0),
            $this->fragmentStore,
        );
    }

    /**
     * Register all registered and compatible modules as blocks
     * @return void
     */
    public function registerBlocks()
    {
        $enabledModules = \Modularity\ModuleManager::$enabled;

        if (function_exists('acf_register_block_type')) {
            Editor\ModuleBlockEditor::registerFields();
            foreach ($this->classes as $class) {
                if (!isset($class->moduleSlug) || !in_array($class->moduleSlug, $enabledModules)
                    || !ModuleBlockContent::usesAcf($class->moduleSlug)) {
                    continue;
                }

                $blockSettings = [
                    'name' => str_replace('mod-', '', $class->moduleSlug),
                    'title' => $class->nameSingular,
                    'icon' => \Modularity\ModuleManager::getIcon($class),
                    'description' => $class->description,
                    'render_callback' => [$this, 'renderBlock'],
                    'category' => 'modules',
                    'moduleName' => $class->slug,
                    'mode' => 'edit',
                    'supports' => array_merge([
                        'jsx' => true,
                        'align' => false,
                        'align_text' => false,
                        'align_content' => false,
                    ], $class->blockSupports),
                ];

                $blockSettings = apply_filters('Modularity/Block/Settings', $blockSettings, $class->slug);

                if (get_post_type_object($class->moduleSlug)?->rest_controller_class === Editor\ModuleRestController::class) {
                    Editor\ModuleBlockEditor::registerBlock($class->moduleSlug, $blockSettings);
                }

                if (!acf_register_block_type($blockSettings)) {
                    error_log('Could not create block for with the id of ' . $class->moduleSlug);
                }
            }
        }
    }

    /**
     * Customize block settings before registration
     *
     * @param array blockSettings The settings array for the block.
     * @param string slug The slug of the block.
     *
     * @return array The modified block settings.
     */
    public function customBlockSettings($blockSettings, $slug)
    {
        if ('script' === $slug) {
            $blockSettings['mode'] = 'edit';
        }

        return $blockSettings;
    }

    /**
     * > This function will add a new variable to the viewData array called `embedContent` and set it
     * to the value of the `embed_code` field in the block's data array
     *
     * @param array viewData The data that will be passed to the view.
     * @param array block The block data
     * @param Modularity\Module\Posts\Posts Object module The module object
     *
     * @return The viewData array is being returned.
     */
    public function customBlockData(array $viewData, array $block, object $module)
    {
        if ('script' === $module->slug && $block['name'] !== 'acf/mod-script') {
            $viewData['embedContent'] = $block['data']['embed_code'];
        }
        return $viewData;
    }

    /**
     * Detect if this may be a module
     *
     * @param string $value
     * @return false|string
     */
    private function isModule(string $value): false|string
    {
        foreach ($this->classes as $object) {
            if ($object->moduleSlug !== $value) {
                continue;
            }

            return $object->moduleSlug;
        }
        return false;
    }

    /**
     * Add location rule to each field group to make them avaible to corresponding block
     * @return array
     */
    public function addLocationRule($group)
    {
        $newGroup = $group;

        foreach ($group['location'] as $location) {
            foreach ($location as $locationRule) {
                if ($locationRule['value'] === 'mod-table') {
                    continue;
                }

                // If the location rule that we are trying to add already exists, return original group
                if (str_contains($locationRule['value'], 'acf/') && $locationRule['param'] === 'block') {
                    return $group;
                }

                if ($this->isModule($locationRule['value']) && $locationRule['operator'] === '==') {
                    $newGroup['location'][] = [
                        [
                            'param' => 'block',
                            'operator' => '==',
                            'value' => \str_replace('mod-', 'acf/', $locationRule['value']),
                        ],
                    ];
                }
            }
        }
        return $newGroup;
    }

    /**
     * Add location rules to block specific group
     * @return array
     */
    public function addLocationRulesToBlockGroup($group)
    {
        if ($group['key'] === 'group_block_specific') {
            foreach ($this->classes as $moduleName => $moduleObject) {
                if (!$moduleObject->expectsTitleField) {
                    continue;
                }

                $group['location'][] = [
                    [
                        'param' => 'block',
                        'operator' => '==',
                        'value' => 'acf/' . $moduleName,
                    ],
                ];
            }
        }
        return $group;
    }

    /**
     * Set the default value of fields if value is missing
     * @return array
     */
    private function setDefaultValues($data, $defaultValues)
    {
        if (is_array($data) && !empty($data)) {
            foreach ($data as $key => &$dataPoint) {
                if (!is_string($key) || !empty($dataPoint)) {
                    continue;
                }

                $isSnakeCased = \str_contains($key, '_');

                if ($isSnakeCased) {
                    $dataPoint = $defaultValues['_' . $key] ?? null;
                } else {
                    $key = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));
                    $dataPoint = $defaultValues['_' . $key] ?? null;
                }
            }
        }

        return $data;
    }

    /**
     * Get the default values of fields
     * @return array
     */
    private function getDefaultValues($blockData)
    {
        $fieldDefaultValues = [];

        foreach ($blockData as $key => $dataPoint) {
            if (stripos($key, '_') === 0) {
                continue;
            }

            if ($defaultValue = get_field_object($key)) {
                if (isset($defaultValue['default_value'])) {
                    $fieldDefaultValues[$key] = $defaultValue['default_value'];
                }
            }
        }

        return $fieldDefaultValues;
    }

    /**
     * The callback used by registerBlocks to render either a block or a notice if validation failed
     * @return void
     */
    public function renderBlock($block, $content = '', $isPreview = false, $postId = 0, $wpBlock = null)
    {
        global $post;

        // Display caches the entire placement, including the sidebar wrapper.
        $placement = $wpBlock->parsed_block['modularityPlacement'] ?? null;
        if ($placement instanceof ModulePlacement) {
            echo $placement->renderView($content);
            return;
        }

        $module = clone $this->classes[$block['moduleName']];

        if ($isPreview && $block['name'] === 'acf/' . $module->moduleSlug) {
            Editor\ModuleBlockEditor::restorePreviewValues($block);
        }
        $ownerId = is_numeric($postId) && $postId > 0 ? (int) $postId : ($post->ID ?? null);
        $cache = $this->createFragmentCache($ownerId, $block, $module, $isPreview);

        if ($cache->start()) { //Start cache
            //Append module data, set default values
            $module->data = $this->setDefaultValues($module->data(), $this->getDefaultValues($block['data']));

            //Add post title & hide title
            $module->data['postTitle'] = apply_filters(
                'the_title',
                $block['data']['custom_block_title'] ?? $block['data']['field_block_title'] ?? '',
            );
            $module->data['hideTitle'] = $module->data['postTitle'] ? false : true;

            if ($block['name'] === 'acf/' . $module->moduleSlug) {
                $module->data['postTitle'] = $ownerId && get_post_status($ownerId) !== 'auto-draft'
                    ? get_post_field('post_title', $ownerId) : '';
                if ($isPreview && isset($block['modularityPreviewTitle'])) {
                    $module->data['postTitle'] = sanitize_text_field($block['modularityPreviewTitle']);
                }
                if ($block['name'] === 'acf/mod-text') {
                    $module->data['postContent'] = '<InnerBlocks templateLock="false" template="' . esc_attr(wp_json_encode([['core/paragraph']])) . '" />';
                }
                $module->data['hideTitle'] = (bool) get_field('modularity-module-hide-title');
            }

            //Set anchor
            if (!empty($block['anchor'])) {
                $block['data']['anchor'] = $block['anchor'];
            }

            //Get view name
            $view = str_replace('.blade.php', '', $module->template());
            $view = !empty($view) ? $view : $block['moduleName'];

            //Add post type
            $viewData = array_merge([
                'post_type' => $module->moduleSlug,
            ], $module->data);

            //Adds block data raw to view
            $viewData['blockData'] = $block;
            // Add block data if missing from current viewData
            foreach ($block['data'] as $key => $data) {
                if (!empty($viewData[$key])) {
                    continue;
                }

                $viewData[$key] = $data;
            }

            //Module views use $ID for element ids, blocks have no module post ID
            if (empty($viewData['ID'])) {
                $viewData['ID'] = $block['id'] ?? uniqid('block_');
            }

            //Filter view data
            $viewData = apply_filters('Modularity/Block/Data', $viewData, $block, $module);
            $name = $block['name'] === 'acf/' . $module->moduleSlug ? 'acf/' . $module->slug : $block['name'];
            $viewData = apply_filters('Modularity/Block/' . $name . '/Data', $viewData, $block, $module);

            $renderedView = '';
            if ($this->validateFields($viewData)) {
                $display = App::$display ?? new Display($this->wpUtilService);
                $renderedView = (string) $display->renderView($view, $viewData);

                //If result is empty, display error for admins
                $viewContainsData = (bool) !empty(preg_replace('/\s+/', '', strip_tags($renderedView, ['img'])));
                if (is_admin() && $module->useEmptyBlockNotice && !$viewContainsData) {
                    $renderedView = $this->displayNotice(
                        $module->nameSingular,
                        __('Your settings rendered an empty result. Try other settings.', 'modularity'),
                    );
                }
            } elseif (Module::canEditModules()) {
                $renderedView = $this->displayNotice(
                    $module->nameSingular,
                    $module->data['lang']->configurationMessage ?? $module->data['configurationMessage'] ?? __('Please fill in all required fields.', 'municipio'),
                );
            }

            if (!$module->dataFetched) {
                error_log('Class ' . get_class($module) . ' must use the getFields function to ensure block compability.');
            }

            $wrapModule = apply_filters('Modularity/Block/DisplayBlockWrapper', true);
            $scopeValue = 's-' . $module->moduleSlug;
            if ($wrapModule) {
                $classes = [
                    "modularity-mod-{$block['moduleName']}",
                    "block-modularity-mod-{$block['moduleName']}",
                ];

                if (is_callable([$module, 'wrapperClasses'])) {
                    $classes = array_merge($classes, (array) $module->wrapperClasses());
                }

                // Add WordPress' extra classes
                if (isset($block['className']) && !empty($block['className'])) {
                    $classes = array_merge($classes, explode(' ', $block['className']));
                }

                $renderedView = '<div class="' . implode(' ', $classes) . '" data-scope="' . esc_attr($scopeValue) . ';">' . $renderedView . '</div>';
            } else {
                $renderedView = $this->addDataScopeToFirstTag($renderedView, $scopeValue);
            }

            // Render block view if validated correctly
            echo $renderedView; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

            $cache->stop(); //Stop cache
        }
    }

    /**
     * Validates the required fields
     * @return boolean
     */
    private function validateFields($fields, $whitelist = ['hideTitle', 'postTitle'])
    {
        $valid = true;

        foreach ($fields as $key => $value) {
            //Whitelisted (do not check)
            if (in_array($key, $whitelist)) {
                continue;
            }

            $fieldObject = get_field_object($key);

            if (is_array($fieldObject) && !empty($fieldObject)) {
                //Skip validation of decendants
                if (isset($fieldObject['parent']) && str_contains($fieldObject['parent'], 'field_')) {
                    continue;
                }

                //Check if required field has a value
                if ($fieldObject['required'] && (!$fieldObject['value'] && $fieldObject['value'] !== '0')) {
                    $valid = false;
                }
            }
        }

        return $valid;
    }

    /**
     * Add block containing custom block title field.
     * Replaces post title field.
     *
     * @return void
     */
    public function addBlockFieldGroup()
    {
        acf_add_local_field_group([
            'menu_order' => -1,
            'key' => 'group_block_specific',
            'title' => __('Block settings', 'modularity'),
            'location' => [],
            'fields' => [
                [
                    'key' => 'field_block_title',
                    'label' => __('Title', 'modularity'),
                    'name' => 'custom_block_title',
                    'type' => 'text',
                ],
            ],
        ]);
    }

    /**
     * Returns (error) notices to user.
     * Rendered by notice component via notice module.
     *
     * @return string
     */
    private function displayNotice($moduleName, $message)
    {
        $display = new Display($this->wpUtilService);
        $view = 'notice';
        $noticeData = [
            'hideTitle' => false,
            'post_type' => 'mod-notice',
            'postTitle' => $moduleName,
            'notice_text' => $message,
            'notice_type' => 'info',
            'icon' => ['name' => 'info'],
            'postTitle' => $moduleName,
        ];

        return $display->renderView($view, $noticeData);
    }

    /**
     * Default block type arguments
     *
     * @param array $args
     * @return array
     */
    public function blockTypeArgs($args)
    {
        if (str_starts_with($args['name'], 'acf/mod-')) {
            return $args;
        }
        $args['supports'] = array_merge($args['supports'], [
            'anchor' => true,
        ]);
        return $args;
    }

    /**
     * Add data-scope to the first HTML start tag in block content.
     *
     * @param string $markup The markup to process.
     * @param string $scopeValue The scope value.
     *
     * @return string
     */
    private function addDataScopeToFirstTag(string $markup, string $scopeValue): string
    {
        if (stripos($markup, 'data-scope=') !== false) {
            return $markup;
        }

        $updatedMarkup = preg_replace(
            '/<([a-zA-Z0-9:-]+)\b(?![^>]*\bdata-scope=)/',
            '<$1 data-scope="' . esc_attr($scopeValue) . ';"',
            $markup,
            1,
        );

        return is_string($updatedMarkup) ? $updatedMarkup : $markup;
    }
}
