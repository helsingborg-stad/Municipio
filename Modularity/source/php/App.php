<?php

declare(strict_types=1);

namespace Modularity;

use Modularity\Editor\ModuleEditors;
use Modularity\Helper\FragmentCache\FragmentStoreFactory;
use Modularity\Private\PrivateAcfFields;
use Municipio\Helper\WpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;
use WpUtilService\WpUtilServiceInterface;

class App
{
    public static $display = null;
    public static $moduleManager = null;
    public $editor = null;
    private $modularityLangKey = 'modularityLang';
    private EnqueueManagerInterface $wpEnqueue;
    private bool $hasUserEditableList = false;

    public function __construct(
        private WpUtilServiceInterface $wpUtilService,
    ) {
        $this->wpEnqueue = $this->wpUtilService->enqueue(__DIR__, 'Modularity/assets/dist');

        add_action('admin_enqueue_scripts', [$this, 'enqueueAdmin'], 950);
        add_action('enqueue_block_assets', [$this, 'enqueueBlockEditorStyles']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueueBlockEditor']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueFront'], 950);
        add_filter('Modularity/Display/Markup', [$this, 'detectFrontendAssets'], 10, 2);
        add_action('Modularity/Cache/Markup', [$this, 'detectFrontendAssets']);
        add_action('admin_menu', [$this, 'addAdminMenuPage']);
        add_action('admin_init', [$this, 'addCaps']);
        add_filter('acf/fields/post_object/query', [$this, 'removeFromAcfPostQuery'], 99, 3);

        // Main hook
        do_action('Modularity');

        /**
         * Redirect top level Modularity page to the Modularity options page
         */
        add_action('load-toplevel_page_modularity', static function () {
            wp_redirect(admin_url('admin.php?page=modularity-options'));
        });

        $this->setupAdminBar();

        new Ajax();
        new Options\General();

        if (ModuleEditors::enabled(ModuleEditors::CLASSIC)) {
            (new Options\ArchivesAdminPage())->addHooks();
            (new Options\SingleAdminPage())->addHooks();
        }

        // Rest Controllers
        $modulesRestController = new Api\V1\Modules($this->wpUtilService);
        $modulesRestController->register_routes();

        self::$moduleManager = new ModuleManager($this->wpUtilService);

        $this->editor = new Editor($this->wpEnqueue);
        if (ModuleEditors::enabled(ModuleEditors::FRONTEND)) {
            new Editor\FrontendEditor($this->editor);
        }
        $fragmentStore = (new FragmentStoreFactory(WpService::get(), WpService::get()))->create();
        self::$display = new Display($this->wpUtilService, $fragmentStore);

        if (is_admin()) {
            new PrivateAcfFields();
        }

        new Helper\Acf();
        (new CachePurge($fragmentStore, WpService::get()))->addHooks();

        new Search();
        (new \Modularity\SearchIndex(WpService::get()))->addHooks();

        new Language();

        add_action('post_updated', [$this, 'updatePostModifiedDateOnPostsRelatedToModule'], 10, 2);
        add_action('updated_post_meta', [$this, 'updatePostModifiedDateOnMetaUpdate'], 10, 4);
        add_action('deleted_post_meta', [$this, 'updatePostModifiedDateOnMetaUpdate'], 10, 4);

        add_action('widgets_init', static function () {
            register_widget('\Modularity\Widget');
        });
    }

    public function addCaps()
    {
        $admin = get_role('administrator');
        if (is_a($admin, 'WP_Role') && $admin->has_cap('edit_module')) {
            return;
        }

        $caps = [
            'administrator' => [
                'edit_module',
                'edit_modules',
                'edit_other_modules',
                'publish_modules',
                'read_modules',
                'delete_module',
            ],
            'editor' => [
                'edit_module',
                'edit_modules',
                'edit_other_modules',
                'publish_modules',
                'read_modules',
                'delete_module',
            ],
            'author' => [
                'edit_module',
                'edit_modules',
                'edit_other_modules',
                'publish_modules',
                'read_modules',
            ],
        ];

        foreach ($caps as $roleId => $cap) {
            $role = get_role($roleId);
            if (!$role) {
                continue;
            }

            foreach ($cap as $item) {
                $role->add_cap($item);
            }
        }
    }

    /**
     * Add buttons to admin bar (public)
     * @return void
     */
    public function setupAdminBar()
    {
        // Link to editor from page
        add_action(
            'admin_bar_menu',
            function () {
                if (is_admin() || !current_user_can('edit_posts')) {
                    return;
                }

                $options = get_option('modularity-options');

                global $wp_admin_bar;
                global $post;

                $editorLink = admin_url('options.php?page=modularity-editor&id=' . get_the_id());

                $archiveSlug = \Modularity\Helper\Wp::getArchiveSlug();
                if ($archiveSlug && ($postId = \Modularity\Editor::pageForPostTypeTranscribe($archiveSlug))) {
                    $editorLink = admin_url('options.php?page=modularity-editor&id=' . $postId);
                }

                if (isset($options['enabled-post-types']) && is_array($options['enabled-post-types']) && !in_array(get_post_type(), $options['enabled-post-types'])) {
                    $editorLink = null;
                }

                $editorLink = apply_filters(
                    'Modularity/adminbar/editor_link',
                    $editorLink,
                    $post,
                    $archiveSlug,
                    $this->currentUrl(),
                );

                if (empty($editorLink)) {
                    return;
                }

                $frontend = Editor\FrontendEditor::url(Editor\FrontendEditor::ownerId());
                $classic = ModuleEditors::enabled(ModuleEditors::CLASSIC) ? $editorLink : null;
                foreach (ModuleEditors::adminBarNodes($classic, $frontend) as $node) {
                    $wp_admin_bar->add_node($node);
                }
            },
            1050,
        );
    }

    public function currentUrl($querystring = true)
    {
        $url = '//' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

        if (!$querystring) {
            $url = preg_replace('/\?(.*)/', '', $url);
        }

        return $url;
    }

    public function enqueueFront()
    {
        $this->wpEnqueue->add('css/modularity.css');

        if (!current_user_can('edit_posts')) {
            return;
        }

        $this->wpEnqueue
            ->add('js/modularity-editor.js', [], null, true)
            ->with()
            ->translation($this->modularityLangKey, $this->getModularityTranslations());

        //Register admin specific scripts/styling here
        if (wp_script_is('jquery', 'registered') && !wp_script_is('jquery', 'enqueued')) {
            wp_enqueue_script('jquery');
        }
    }

    /**
     * Detect optional frontend behaviour from the final module markup.
     *
     * Assets are enqueued as soon as they are detected. Municipio captures
     * wp_footer() before Blade renders modules, so the handle is also handed
     * to the theme's late asset printing.
     */
    public function detectFrontendAssets(string $markup, mixed $module = null): string
    {
        if (!$this->hasUserEditableList && str_contains($markup, 'data-js-user-editable')) {
            $this->hasUserEditableList = true;
            $this->enqueueUserEditableList();
        }

        return $markup;
    }

    /**
     * Enqueue the script that saves user editable lists.
     */
    private function enqueueUserEditableList(): void
    {
        $this->wpEnqueue->add('js/user-editable-list.js', ['wp-api'], null, true);
        \Municipio\Theme\AssetRequirements::requireLateScript('js-user-editable-listjs');
    }

    public function enqueueBlockEditor()
    {
        if ($modulesEditorId = \Modularity\Helper\Wp::isGutenbergEditor()) {
            $this->wpEnqueue->add('js/block-validation.js');
            $url = ModuleEditors::preferredUrl($modulesEditorId);
            if (!$url) {
                return;
            }
            $this->wpEnqueue
                ->add(
                    'js/edit-modules-block-editor.js',
                    ['wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components'],
                    null,
                    true,
                ) // dependencies
                ->with()
                ->translation('modularityBlockEditor', [
                    'editModulesLinkLabel' => __('Edit Modules', 'municipio'),
                    'editModulesLinkHref' => $url,
                ]);
        }
    }

    /**
     * Enqueues module styles within the Gutenberg editor canvas.
     *
     * @return void
     */
    public function enqueueBlockEditorStyles(): void
    {
        if (is_admin()) {
            // Shared module presentation styles belong in the editor canvas.
            // enqueue_block_assets is iframe-safe; enqueueAdmin deliberately
            // does not load this stylesheet in Gutenberg's parent document.
            $this->wpEnqueue
                ->add('css/modularity.css')
                ->add('css/modularity-block-editor.css');
        }
    }

    /**
     * Enqueues scripts and styles
     * @return void
     */
    public function enqueueAdmin()
    {
        // Gutenberg loads content styles in its iframe. Its block-specific
        // stylesheet is registered on enqueue_block_assets; loading this
        // legacy Modularity admin stylesheet here makes WordPress inject it
        // into the iframe from the wrong context.
        if (!$this->isModularityPage()) {
            return;
        }

        $this->wpEnqueue
            ->add('css/modularity.css')
            ->add('css/modularity-admin.css')
            ->add('js/modularity-editor.js', ['wp-api'], null, true)
            ->with()
            ->translation($this->modularityLangKey, $this->getModularityTranslations())
            ->add('js/dynamic-map-acf.js', ['jquery'])
            ->add('js/modularity-text-module.js');

        add_action('admin_head', static function () {
            echo "
                <script>
                    var admin_url = '" . admin_url() . "';
                </script>
            ";
        });

        add_action('admin_head', static function () {
            echo "
                <script>
                    if(typeof $ === 'undefined' && typeof jQuery !== 'undefined') {
                        var $ = jQuery;
                    }
                </script>
            ";
        });

        // If editor
        if (\Modularity\Helper\Wp::isEditor()) {
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('jquery-ui-draggable');
            wp_enqueue_script('jquery-ui-droppable');

            add_action(
                'admin_head',
                static function () {
                    global $post;
                    global $archive;

                    if (isset($_GET['id']) && is_numeric($_GET['id']) && get_post_status($_GET['id'])) {
                        $id = $_GET['id'];
                    } else {
                        $id = isset($post->ID) ? $post->ID : "'" . $archive . "'";
                    }

                    echo '
                    <script>
                        var modularity_post_id = ' . $id . '
                    </script>
                ';
                },
                10,
            );
        }
    }

    private function getModularityTranslations(): array
    {
        return [
            'langvisibility' => __('Toggle visibility', 'municipio'),
            'editModule' => __('Edit %s', 'municipio'),
            'langedit' => __('Edit', 'municipio'),
            'langimport' => __('Import', 'municipio'),
            'langremove' => __('Remove', 'municipio'),
            'langhide' => __('Hide module', 'municipio'),
            'actionRemove' => __('Are you sure you want to remove this module?', 'municipio'),
            'isSaving' => __('Saving…', 'municipio'),
            'modules' => __('Modules', 'municipio'),
            'close' => __('Close', 'municipio'),
            'width' => __('Width', 'municipio'),
            'widthOptions' => $this->editor->getWidthOptions(),
            'deprecated' => __('Deprecated', 'municipio'),
        ];
    }

    /**
     * Check if current page is a modularity page
     * @return boolean
     */
    public function isModularityPage()
    {
        $currentScreen = get_current_screen();

        if (!$currentScreen instanceof \WP_Screen) {
            return false;
        }

        $id = $currentScreen->id;
        $action = $currentScreen->action;

        $isModularityPage = str_contains($id, 'modularity') || str_contains($id, 'mod-');
        $isModularityPage |= isset($_GET['action']) && $_GET['action'] === 'edit' && $action === 'add';

        return $isModularityPage;
    }

    public function addAdminMenuPage()
    {
        add_menu_page(
            'Modularity',
            'Modularity',
            'manage_options',
            'modularity',
            static function () {},
            'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iaXNvLTg4NTktMSI/Pg0KPCEtLSBHZW5lcmF0b3I6IEFkb2JlIElsbHVzdHJhdG9yIDE2LjAuMCwgU1ZHIEV4cG9ydCBQbHVnLUluIC4gU1ZHIFZlcnNpb246IDYuMDAgQnVpbGQgMCkgIC0tPg0KPCFET0NUWVBFIHN2ZyBQVUJMSUMgIi0vL1czQy8vRFREIFNWRyAxLjEvL0VOIiAiaHR0cDovL3d3dy53My5vcmcvR3JhcGhpY3MvU1ZHLzEuMS9EVEQvc3ZnMTEuZHRkIj4NCjxzdmcgdmVyc2lvbj0iMS4xIiBpZD0iQ2FwYV8xIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHhtbG5zOnhsaW5rPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5L3hsaW5rIiB4PSIwcHgiIHk9IjBweCINCgkgd2lkdGg9IjU0Ljg0OXB4IiBoZWlnaHQ9IjU0Ljg0OXB4IiB2aWV3Qm94PSIwIDAgNTQuODQ5IDU0Ljg0OSIgc3R5bGU9ImVuYWJsZS1iYWNrZ3JvdW5kOm5ldyAwIDAgNTQuODQ5IDU0Ljg0OTsiDQoJIHhtbDpzcGFjZT0icHJlc2VydmUiPg0KPGc+DQoJPGc+DQoJCTxnPg0KCQkJPHBhdGggZD0iTTU0LjQ5NywzOS42MTRsLTEwLjM2My00LjQ5bC0xNC45MTcsNS45NjhjLTAuNTM3LDAuMjE0LTEuMTY1LDAuMzE5LTEuNzkzLDAuMzE5Yy0wLjYyNywwLTEuMjU0LTAuMTA0LTEuNzktMC4zMTgNCgkJCQlsLTE0LjkyMS01Ljk2OEwwLjM1MSwzOS42MTRjLTAuNDcyLDAuMjAzLTAuNDY3LDAuNTI0LDAuMDEsMC43MTZMMjYuNTYsNTAuODFjMC40NzcsMC4xOTEsMS4yNTEsMC4xOTEsMS43MjksMEw1NC40ODgsNDAuMzMNCgkJCQlDNTQuOTY0LDQwLjEzOSw1NC45NjksMzkuODE3LDU0LjQ5NywzOS42MTR6Ii8+DQoJCQk8cGF0aCBkPSJNNTQuNDk3LDI3LjUxMmwtMTAuMzY0LTQuNDkxbC0xNC45MTYsNS45NjZjLTAuNTM2LDAuMjE1LTEuMTY1LDAuMzIxLTEuNzkyLDAuMzIxYy0wLjYyOCwwLTEuMjU2LTAuMTA2LTEuNzkzLTAuMzIxDQoJCQkJbC0xNC45MTgtNS45NjZMMC4zNTEsMjcuNTEyYy0wLjQ3MiwwLjIwMy0wLjQ2NywwLjUyMywwLjAxLDAuNzE2TDI2LjU2LDM4LjcwNmMwLjQ3NywwLjE5LDEuMjUxLDAuMTksMS43MjksMGwyNi4xOTktMTAuNDc5DQoJCQkJQzU0Ljk2NCwyOC4wMzYsNTQuOTY5LDI3LjcxNiw1NC40OTcsMjcuNTEyeiIvPg0KCQkJPHBhdGggZD0iTTAuMzYxLDE2LjEyNWwxMy42NjIsNS40NjVsMTIuNTM3LDUuMDE1YzAuNDc3LDAuMTkxLDEuMjUxLDAuMTkxLDEuNzI5LDBsMTIuNTQxLTUuMDE2bDEzLjY1OC01LjQ2Mw0KCQkJCWMwLjQ3Ny0wLjE5MSwwLjQ4LTAuNTExLDAuMDEtMC43MTZMMjguMjc3LDQuMDQ4Yy0wLjQ3MS0wLjIwNC0xLjIzNi0wLjIwNC0xLjcwOCwwTDAuMzUxLDE1LjQxDQoJCQkJQy0wLjEyMSwxNS42MTQtMC4xMTYsMTUuOTM1LDAuMzYxLDE2LjEyNXoiLz4NCgkJPC9nPg0KCTwvZz4NCjwvZz4NCjxnPg0KPC9nPg0KPGc+DQo8L2c+DQo8Zz4NCjwvZz4NCjxnPg0KPC9nPg0KPGc+DQo8L2c+DQo8Zz4NCjwvZz4NCjxnPg0KPC9nPg0KPGc+DQo8L2c+DQo8Zz4NCjwvZz4NCjxnPg0KPC9nPg0KPGc+DQo8L2c+DQo8Zz4NCjwvZz4NCjxnPg0KPC9nPg0KPGc+DQo8L2c+DQo8Zz4NCjwvZz4NCjwvc3ZnPg0K',
            100,
        );
    }

    /**
     * Removes specific post types from the ACF post query.
     *
     * @param array $args The query arguments.
     * @param string $field The ACF field name.
     * @param int $id The post ID.
     * @return array The modified query arguments.
     */
    public function removeFromAcfPostQuery($args, $field, $id)
    {
        $args['post_type'] = array_filter($args['post_type'] ?? [], static function ($postType) {
            return !str_contains($postType, 'mod-');
        });

        return $args;
    }

    /**
     * Updates the post_modified date on posts related to a specific module.
     *
     * @param int $postId The ID of the module post.
     * @param \WP_Post $postAfter The WP_Post object after the update.
     *
     * @return void
     */
    public function updatePostModifiedDateOnPostsRelatedToModule(int $postId, \WP_Post $post)
    {
        // Bail early if not a module
        if (!str_starts_with($post->post_type, 'mod-')) {
            return;
        }

        $updateDateOnPostsRelatedToModule = new Helper\UpdateDateOnPostsRelatedToModule(self::$moduleManager);
        $updateDateOnPostsRelatedToModule->update($post);
    }

    /**
     * Updates the post_modified date when modularity-modules post meta is updated
     *
     * @param int|array $metaId The meta ID.
     * @param int $postId The post ID.
     * @param string $metaKey The meta key.
     * @param mixed $metaValue The meta value.
     *
     * @return void
     */
    public function updatePostModifiedDateOnMetaUpdate(int|array $metaId, int $postId, string $metaKey, $metaValue)
    {
        // Bail early if not an update of the modularity-modules
        if (!in_array($metaKey, ['modularity-modules']) || !is_array($metaValue)) {
            return;
        }

        // Unhook post_updated to prevent infinite loops
        remove_action('post_updated', [$this, 'updatePostModifiedDateOnPostsRelatedToModule'], 10, 2);
        // Update the current post
        wp_update_post([
            'ID' => $postId,
            'post_modified' => current_time('mysql'),
            'post_modified_gmt' => current_time('mysql', 1),
        ]);
        // Add the hook back once the post has been updated
        add_action('post_updated', [$this, 'updatePostModifiedDateOnPostsRelatedToModule'], 10, 2);
    }
}
