<?php

declare(strict_types=1);

namespace Modularity;

use enshrined\svgSanitize\Sanitizer as SVGSanitize;
use WpUtilService\WpUtilServiceInterface;

class ModuleManager
{
    private const MODULE_USAGE_POST_LIST_CACHE_TTL = 900;

    /**
     * Prefix for module slugs
     * @var  string
     */
    const MODULE_PREFIX = 'mod-';

    /**
     * Holds all module's settings
     * @var array
     */
    public static $moduleSettings = [];

    /**
     * Holds a list of registered modules
     * @var array
     */
    public static $registered = [];

    /**
     * Holds namespaces for each and every module class
     * @var array
     */
    public static $classes = [];

    /**
     * Holds a list of available (initialized) modules
     * @var array
     */
    public static $available = [];

    /**
     * Holds a list of enabled modules
     * @var array
     */
    public static $enabled = [];

    /**
     * Holds a list of deprecated modules
     * @var array
     */
    public static $deprecated = [];

    /**
     * Available width settings for modules
     * @var array
     */
    public static $widths = [];

    public static $blockManager = null;

    public function __construct(
        private WpUtilServiceInterface $wpUtilService,
    ) {
        self::$blockManager = new \Modularity\BlockManager($wpUtilService);

        // Init modules
        add_action(
            'init',
            function () {
                self::$enabled = self::getEnabled();
                self::$registered = $this->getRegistered();

                $this->init();
            },
            10,
        );

        // Hide title option
        add_action('edit_form_before_permalink', [$this, 'hideTitleCheckbox']);
        add_action('save_post', [$this, 'saveHideTitleCheckbox'], 10, 2);

        // Shortcode metabox
        add_action('add_meta_boxes', [$this, 'shortcodeMetabox']);

        // Add usage metabox
        add_action('add_meta_boxes', [$this, 'whereUsedMetaBox']);

        // Description meta box
        add_action('add_meta_boxes', [$this, 'descriptionMetabox'], 5);
        add_action('save_post', [$this, 'descriptionMetaboxSave']);

        // Possibly show notice nag when editing module used in several places
        add_action('admin_notices', [$this, 'maybeShowEditModuleUsageNoticeNag']);
    }

    /**
     * Get available modules (WP filter)
     * @return array
     */
    public function getRegistered($getBundled = true)
    {
        if ($getBundled) {
            $bundeled = $this->getBundeled();
            self::$registered = array_merge(self::$registered, $bundeled);
        }

        return apply_filters('Modularity/Modules', self::$registered);
    }

    /**
     * Get enabled modules id: s
     * @return array
     */
    public static function getEnabled()
    {
        $options = get_option('modularity-options');

        if (!isset($options['enabled-modules'])) {
            return [];
        }

        return $options['enabled-modules'];
    }

    /**
     * Gets bundeled modules
     * @return array
     */
    public function getBundeled(): array
    {
        $directory = MODULARITY_PATH . 'source/php/Module/';
        $bundeled = [];

        foreach (@glob($directory . '*', GLOB_ONLYDIR) as $folder) {
            $bundeled[$folder] = basename($folder);
        }

        return $bundeled;
    }

    /**
     * Initializes modules
     * @return void
     */
    public function init()
    {
        foreach (self::$registered as $path => $module) {
            $path = trailingslashit($path);
            $source = $path . $module . '.php';
            $namespace = \Modularity\Helper\File::getModuleNamespace($source);

            if (!$namespace) {
                continue;
            }

            require_once $source;
            $class = $namespace . '\\' . $module;
            $class = new $class(null, [], $this->wpUtilService);

            $this->register($class);
            self::$blockManager->classes[$class->slug] = $class;
        }

        self::$blockManager->registerBlocks();

        do_action('Modularity/Init', $this);
    }

    /**
     * Registers a module with all it's components (post types etc)
     * @param  object $class Module class (\Modularity\Module extension)
     * @return string        Module's post type slug
     */
    public function register($class)
    {
        if (empty($class->slug)) {
            return;
        }

        if (!is_multisite() && $class->multisiteOnly) {
            return;
        }

        $postTypeSlug = self::prefixSlug($class->slug);
        self::$classes[$postTypeSlug] = $class;

        // Set labels
        $labels = [
            'name' => _x($class->nameSingular, 'post type general name', 'modularity'),
            'singular_name' => _x($class->nameSingular, 'post type singular name', 'modularity'),
            'menu_name' => _x($class->namePlural, 'admin menu', 'modularity'),
            'name_admin_bar' => _x($class->nameSingular, 'add new on admin bar', 'modularity'),
            'add_new' => _x('Add New', 'add new button', 'modularity'),
            'add_new_item' => sprintf(__('Add new %s', 'municipio'), $class->nameSingular),
            'new_item' => sprintf(__('New %s', 'municipio'), $class->nameSingular),
            'edit_item' => sprintf(__('Edit %s', 'municipio'), $class->nameSingular),
            'view_item' => sprintf(__('View %s', 'municipio'), $class->nameSingular),
            'all_items' => sprintf(__('Edit %s', 'municipio'), $class->namePlural),
            'search_items' => sprintf(__('Search %s', 'municipio'), $class->namePlural),
            'parent_item_colon' => sprintf(__('Parent %s', 'municipio'), $class->namePlural),
            'not_found' => sprintf(__('No %s', 'municipio'), $class->namePlural),
            'not_found_in_trash' => sprintf(__('No %s in trash', 'municipio'), $class->namePlural),
        ];

        // Set args
        $args = [
            'labels' => $labels,
            'description' => __($class->description, 'modularity'),
            'public' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => false,
            'show_ui' => true,
            'show_in_nav_menus' => false,
            'show_in_menu' => $this->showInAdminMenu() ? 'modularity' : false,
            'has_archive' => false,
            'rewrite' => false,
            'hierarchical' => false,
            'menu_position' => 100,
            'menu_icon' => $class->icon,
            'supports' => array_merge($class->supports, ['title', 'revisions', 'author']),
            'capabilities' => [
                'edit_post' => 'edit_module',
                'edit_posts' => 'edit_modules',
                'edit_others_posts' => 'edit_other_modules',
                'publish_posts' => 'publish_modules',
                'read_post' => 'read_module',
                'read_private_posts' => 'read_private_posts',
                'delete_post' => 'delete_module',
            ],
            'map_meta_cap' => true,
        ];

        //Disable from search search pages (someone did a huge mistake designing this feature)
        if (is_search()) {
            $args['exclude_from_search'] = true;
        }

        // Get menu icon
        if (empty($args['menu_icon']) && ($icon = self::getIcon($class))) {
            $args['menu_icon'] = $icon;
            $args['menu_icon_auto_import'] = true;
        }

        // Register the post type if module is enabled
        if (in_array($postTypeSlug, self::$enabled)) {
            if (isset($class->isBlockCompatible)) {
                _doing_it_wrong(
                    __METHOD__,
                    sprintf(
                        /* translators: %s: PHP class of the module. */
                        __('Remove <code>$isBlockCompatible</code> from <code>%s</code>. All modules must support blocks. This setting is ignored.', 'municipio'),
                        esc_html(get_class($class)),
                    ),
                    '6.90.35',
                );
            }

            $editor = new Editor\ModuleBlockEditor($postTypeSlug);
            $args = $editor->configure($args);
            register_post_type($postTypeSlug, $args);
            $this->setupListTableField($postTypeSlug);

            $class->plugin = (array) $class->plugin;

            if (!empty($class->plugin)) {
                // Fallback to enable old modules to register their plugins
                if (!is_array($class->plugin)) {
                    $class->plugin = [$class->plugin];
                }

                // Ability to filter path
                $class->plugin = apply_filters('Modularity/Register/Plugin', $class->plugin, $postTypeSlug);

                // Include
                foreach ($class->plugin as $plugin) {
                    /**
                     * Deprecated
                     * @todo  Remove……
                     */
                    trigger_error(
                        'Deprecation message: Modularity module "'
                        . $postTypeSlug
                        . '" is using a deprecated way of including plugins. Use the wp action "Modularity/Plugins" to load plugins instead.',
                        E_USER_WARNING,
                    );

                    if (file_exists($plugin)) {
                        require_once $plugin;
                    } elseif (file_exists(MODULARITY_PATH . 'plugins/' . $plugin)) {
                        require_once MODULARITY_PATH . 'plugins/' . $plugin;
                    }
                }
            }
        }

        // Check if module is deprecated
        if ($class->isDeprecated) {
            \Modularity\ModuleManager::$deprecated[] = $postTypeSlug;
        }

        // Add to list of available modules
        \Modularity\ModuleManager::$available[$postTypeSlug] = $args;

        // Store settings of each module in static var
        self::$moduleSettings[$postTypeSlug] = [
            'moduleSlug' => $postTypeSlug,
            'slug' => $class->slug,
            'singular_name' => $class->nameSingular,
            'plural_name' => $class->namePlural,
            'description' => $class->description,
            'supports' => $class->supports,
            'icon' => $class->icon,
            'plugin' => $class->plugin,
            'cache_ttl' => $class->cacheTtl,
            'hide_title' => $class->hideTitle,
        ];

        $class->moduleSlug = $postTypeSlug;

        return $postTypeSlug;
    }

    /**
     * Prefixes module post type slug if needed
     * @param  string $slug
     * @return string
     */
    public static function prefixSlug(string $slug): string
    {
        if (substr($slug, 0, strlen(self::MODULE_PREFIX)) !== self::MODULE_PREFIX) {
            $slug = self::MODULE_PREFIX . $slug;
        }

        if (strlen($slug) > 20) {
            $slug = substr($slug, 0, 20);
        }

        $slug = strtolower($slug);

        return $slug;
    }

    /**
     * Get bundeled icon
     * @param  string $path Path to module folder
     * @return string
     */
    public static function getIcon($class): string
    {
        static $icons = [];

        if (!$class->assetDir) {
            return '';
        }

        $path = $class->assetDir . 'icon.svg';

        if (array_key_exists($path, $icons)) {
            return $icons[$path];
        }

        //Look for icon (including cleaning)
        if (!file_exists($path)) {
            return $icons[$path] = '';
        }

        // Sanitizing parses the SVG, which is costly to do for every module on
        // every request, so the result is cached until the file changes.
        $cacheKey = 'module-icon-' . hash('xxh128', $path . '|' . filemtime($path));
        $icon     = function_exists('wp_cache_get') ? wp_cache_get($cacheKey, 'modularity') : false;

        if (!is_string($icon)) {
            $sanitizer = new SVGSanitize();
            $sanitizer->minify(true);
            $sanitizer->removeXMLTag(true);
            $icon = (string) $sanitizer->sanitize(file_get_contents($path));

            if (function_exists('wp_cache_set')) {
                wp_cache_set($cacheKey, $icon, 'modularity', DAY_IN_SECONDS);
            }
        }

        return $icons[$path] = $icon;
    }

    /**
     * Check if the module should be displayed in the admin menu
     * @return boolean
     */
    public function showInAdminMenu()
    {
        $options = get_option('modularity-options');

        if (isset($options['show-modules-in-menu']) && $options['show-modules-in-menu'] == 'on') {
            return true;
        }

        return false;
    }

    /**
     * Adds checkbox to post edit page to hide title
     * @return void
     */
    public function hideTitleCheckbox()
    {
        global $post;

        if (substr($post->post_type, 0, 4) != 'mod-') {
            return;
        }

        $current = self::$moduleSettings[$post->post_type]['hide_title'];

        if (strlen(get_post_meta($post->ID, 'modularity-module-hide-title', true)) > 0) {
            $current = boolval(get_post_meta($post->ID, 'modularity-module-hide-title', true));
        }

        $checked = checked(true, $current, false);

        echo
            '<div>
            <label style="cursor:pointer;">
            <input type="checkbox" name="modularity-module-hide-title" value="1" '
            . $checked
            . '>
                '
            . __('Hide title', 'municipio')
                . '
            </label>
        </div>'
        ;
    }

    /**
     * Saves the hide title checkboc
     * @param  int $postId
     * @param  WP_Post $post
     * @return void
     */
    public function saveHideTitleCheckbox($postId, $post)
    {
        if (substr($post->post_type, 0, 4) != 'mod-') {
            return;
        }

        if (get_post_type_object($post->post_type)?->rest_controller_class === Editor\ModuleRestController::class
            && ModuleBlockContent::upgrade($post->post_type, $post->post_content) !== null) {
            return;
        }

        if (!isset($_POST['modularity-module-hide-title'])) {
            update_post_meta($post->ID, 'modularity-module-hide-title', 0);
            return;
        }

        update_post_meta($post->ID, 'modularity-module-hide-title', 1);
        return;
    }

    /**
     * Shortcode metabox
     * @return void
     */
    public function shortcodeMetabox()
    {
        if (empty(self::$enabled)) {
            return;
        }

        add_meta_box(
            'modularity-shortcode',
            'Modularity Shortcode',
            static function () {
                global $post;
                echo '<p>';
                echo __('Copy and paste this shortcode to display the module inline.', 'municipio');
                echo '</p><p>';
                echo
                    '<textarea style="margin-top:10px; overflow: hidden;width: 100%;height:30px;background:#f9f9f9;border:1px solid #ddd;padding:5px;">[modularity id="'
                    . $post->ID
                        . '"]</textarea>'
                ;
                echo '</p>';
            },
            self::$enabled,
            'side',
            'default',
        );
    }

    /**
     * Metabox that shows where the module is used
     * @return void
     */
    public function whereUsedMetaBox()
    {
        if (empty(self::$enabled)) {
            return;
        }

        global $post;
        $module = $this;

        if (is_null($post) || !str_starts_with((string) $post->post_type, self::MODULE_PREFIX)) {
            return;
        }

        $usage = self::getModuleUsage($post->ID);

        add_meta_box(
            'modularity-usage',
            'Module usage',
            static function () use ($module, $usage) {
                if (count($usage) == 0) {
                    echo '<p>' . __('This modules is not used yet.', 'municipio') . '</p>';
                    return;
                }

                echo
                    '<p>'
                    . __('This module is used on the following places:', 'municipio')
                        . '</p><p><ul class="modularity-usage-list">'
                ;

                foreach ($usage as $page) {
                    echo '<li><a href="' . get_permalink($page->post_id) . '">' . $page->post_title . '</a></li>';
                }

                echo '</ul></p>';
            },
            self::$enabled,
            'side',
            'default',
        );
    }

    /**
     * Search database for where the module is used
     * @param  integer $id Module id
     * @return array       List of pages where the module is used
     */
    public static function getModuleUsage(int $id, $limit = false)
    {
        return \Modularity\Helper\ModuleUsageById::getModuleUsageById($id, $limit);
    }

    /**
     * Get cached module usage data for admin post list related views.
     *
     * @param int       $id    Module id.
     * @param int|false $limit Optional result limit.
     *
     * @return mixed Same return shape as self::getModuleUsage().
     */
    public static function getCachedModuleUsageForPostList(int $id, int|false $limit = false)
    {
        $cacheKey    = self::getModuleUsagePostListCacheKey($id, $limit);
        $cachedUsage = get_transient($cacheKey);

        if ($cachedUsage !== false) {
            return $cachedUsage;
        }

        $usage = self::getModuleUsage($id, $limit);
        set_transient($cacheKey, $usage, self::MODULE_USAGE_POST_LIST_CACHE_TTL);

        return $usage;
    }

    /**
     * Get cached module usage count for admin post list related views.
     *
     * @param int $id Module id.
     *
     * @return int
     */
    public static function getCachedModuleUsageCountForPostList(int $id): int
    {
        return count(self::getCachedModuleUsageForPostList($id));
    }

    /**
     * Create cache key for admin post list module usage data.
     *
     * @param int       $id    Module id.
     * @param int|false $limit Optional result limit.
     *
     * @return string
     */
    protected static function getModuleUsagePostListCacheKey(int $id, int|false $limit = false): string
    {
        $limitKey = is_numeric($limit) ? (string) $limit : 'all';

        return sprintf('modularity_module_usage_post_list_%d_%s', $id, $limitKey);
    }

    /**
     * Search database for what pages have specific modules.
     * @param  integer $postType Post type of the module
     * @return array       List of pages where the module is used
     */
    public static function getModulesUsageByName($postType)
    {
        return \Modularity\Helper\ModuleUsageByName::getModuleUsageByName($postType);
    }

    /**
     * Description metabox content
     * @return void
     */
    public function descriptionMetabox()
    {
        if (empty(self::$enabled)) {
            return;
        }

        add_meta_box(
            'modularity-description',
            __('Module description', 'municipio'),
            static function () {
                $description = get_post_meta(get_the_id(), 'module-description', true);
                include MODULARITY_TEMPLATE_PATH . 'editor/modularity-module-description.php';
            },
            self::$enabled,
            'normal',
            'high',
        );
    }

    /**
     * Saves the description
     * @return void
     */
    public function descriptionMetaboxSave()
    {
        if (!isset($_POST['modularity-module-description'])) {
            return;
        }

        update_post_meta(
            intval($_POST['post_ID']),
            'module-description',
            trim($_POST['modularity-module-description']),
        );
    }

    /**
     * Setup list table fields
     * @return void
     */
    public function setupListTableField($slug)
    {
        add_filter('manage_edit-' . $slug . '_columns', [$this, 'listTableColumns']);
        add_action('manage_' . $slug . '_posts_custom_column', [$this, 'listTableColumnContent'], 10, 2);
        add_filter('manage_edit-' . $slug . '_sortable_columns', [$this, 'listTableColumnSorting']);
    }

    /**
     * Define list table columns
     * @param  array $columns  Default columns
     * @return array           Modified columns
     */
    public function listTableColumns($columns)
    {
        $columns = [
            'cb' => '<input type="checkbox">',
            'title' => __('Title'),
            'description' => __('Description'),
            'usage' => __('Usage', 'municipio'),
            'date' => __('Date'),
        ];

        return $columns;
    }

    /**
     * List table column content
     * @param  string $column  Column
     * @param  integer $postId Post id
     * @return void
     */
    public function listTableColumnContent($column, $postId)
    {
        switch ($column) {
            case 'description':
                $description = get_post_meta($postId, 'module-description', true);
                echo !empty($description) ? $description : '';
                break;

            case 'usage':
                $usage = self::getCachedModuleUsageForPostList($postId, 3);

                if (count($usage->data) == 0) {
                    echo __('Not used', 'municipio');
                    break;
                }

                $i = 0;

                foreach ($usage->data as $item) {
                    $i++;

                    if ($i > 1) {
                        echo ', ';
                    }

                    echo '<a href="' . get_permalink($item->post_id) . '">' . $item->post_title . '</a>';
                }

                if ($usage->more > 0) {
                    echo ' (' . $usage->more . ' ' . __('more', 'municipio') . ')';
                }

                break;
        }
    }

    /**
     * Table list column sorting
     * @param  array $columns Default sortable columns
     * @return array          Modified sortable columns
     */
    public function listTableColumnSorting($columns)
    {
        $columns['description'] = 'description';
        $columns['usage'] = 'usage';
        return $columns;
    }

    /**
     * Possibly adds a notice nag if a module is used in more than one place
     * @return void
     */
    public function maybeShowEditModuleUsageNoticeNag()
    {
        $options = get_option('modularity-options');

        // Add admin notice about module usage if setting is enabled
        if (
            isset($options['show-modules-usage-edit-notice-nag'])
            && $options['show-modules-usage-edit-notice-nag'] == 'on'
        ) {
            $screen = get_current_screen();
            $postId = is_numeric(get_the_ID()) ? intval(get_the_ID()) : null;

            if (is_null($postId) || !$screen || !str_starts_with((string) $screen->post_type, self::MODULE_PREFIX)) {
                return;
            }

            $usage = sizeof(ModuleManager::getModuleUsage($postId));

            if ($usage > 1) {
                echo '<div class="notice notice-warning">';
                echo
                    '<p>' . __('<strong>Heads up:</strong> This module is used in several places', 'municipio') . '</p>'
                ;
                echo '</div>';
            }
        }
    }
}
