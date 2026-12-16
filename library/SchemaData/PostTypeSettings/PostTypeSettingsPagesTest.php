<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use AcfService\Implementations\FakeAcfService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostTypeSettingsPagesTest extends TestCase
{
    #[TestDox('a settings page is added to the admin menu of posts, pages and the post types of the theme, and of plugin post types with settings')]
    public function testRegistersPages(): void
    {
        $acfService = new FakeAcfService();
        $pages      = $this->pages(
            acfService: $acfService,
            settings: ['plugin-with-settings' => ['schema_type' => 'Thing'], 'mod-text' => ['easy_reading' => '1']],
            postTypes: [
                $this->postType('post', true, builtin: true),
                $this->postType('page', true, builtin: true),
                $this->postType('attachment', true, builtin: true),
                $this->postType('wp_block', 'edit.php?post_type=wp_block', builtin: true),
                $this->postType('event', true),
                $this->postType('under-pages', 'edit.php?post_type=page'),
                $this->postType('nested-pages', 'nestedpages'),
                $this->postType('hidden', false),
                $this->postType('plugin', true),
                $this->postType('plugin-with-taxonomy', true),
                $this->postType('plugin-with-settings', 'tools.php'),
                $this->postType('mod-text', 'modularity'),
                $this->postType('mod-image', 'modularity'),
            ],
            themePostTypes: ['event', 'under-pages', 'nested-pages', 'hidden'],
            taxonomyPostTypes: ['event', 'plugin-with-taxonomy', 'attachment'],
        );

        $pages->registerPages();

        $registered = array_column(array_column($acfService->methodCalls['addOptionsSubPage'], 0), null, 'menu_slug');
        $this->assertSame(
            [
                'mun-post-type-settings-post',
                'mun-post-type-settings-page',
                'mun-post-type-settings-event',
                'mun-post-type-settings-under-pages',
                'mun-post-type-settings-nested-pages',
                'mun-post-type-settings-plugin-with-taxonomy',
                'mun-post-type-settings-plugin-with-settings',
                'mun-post-type-settings-mod-text',
            ],
            array_keys($registered)
        );
        $this->assertSame('edit.php', $registered['mun-post-type-settings-post']['parent_slug']);
        $this->assertSame('edit.php?post_type=event', $registered['mun-post-type-settings-event']['parent_slug']);
        $this->assertSame('mun_post_type_event', $registered['mun-post-type-settings-event']['post_id']);
        $this->assertSame('manage_options', $registered['mun-post-type-settings-event']['capability']);
        $this->assertSame('Settings', $registered['mun-post-type-settings-event']['menu_title']);
        $this->assertSame('Events settings', $registered['mun-post-type-settings-event']['page_title']);
        $this->assertSame('edit.php?post_type=page', $registered['mun-post-type-settings-under-pages']['parent_slug']);
        $this->assertSame('Under-pagess settings', $registered['mun-post-type-settings-under-pages']['menu_title']);
        $this->assertSame('nestedpages', $registered['mun-post-type-settings-nested-pages']['parent_slug']);
        $this->assertSame('tools.php', $registered['mun-post-type-settings-plugin-with-settings']['parent_slug']);
        $this->assertSame('modularity', $registered['mun-post-type-settings-mod-text']['parent_slug']);
    }

    #[TestDox('a settings page is added to the menu that the Nested Pages plugin replaces the menu of a post type with')]
    public function testUsesNestedPagesMenu(): void
    {
        $postTypes = [
            $this->postType('post', true, builtin: true),
            $this->postType('page', true, builtin: true),
            $this->postType('event', true),
            $this->postType('place', true),
            $this->postType('news', true),
        ];
        $options   = ['nestedpages_posttypes' => [
            'page'  => ['replace_menu' => true],
            'event' => ['replace_menu' => 'true', 'hide_default' => 'true'],
            'place' => ['thumbnails' => []],
            'news'  => ['replace_menu' => false],
        ]];

        $parentSlugs = function (bool $isNestedPagesActive) use ($postTypes, $options): array {
            $acfService = new FakeAcfService();
            $this->pages(
                postTypes: $postTypes,
                acfService: $acfService,
                options: $options,
                themePostTypes: ['event', 'place', 'news'],
                isNestedPagesActive: $isNestedPagesActive,
            )->registerPages();

            return array_column(array_column($acfService->methodCalls['addOptionsSubPage'], 0), 'parent_slug', 'menu_slug');
        };

        $this->assertSame([
            'mun-post-type-settings-post'  => 'edit.php',
            'mun-post-type-settings-page'  => 'nestedpages',
            'mun-post-type-settings-event' => 'nestedpages-event',
            'mun-post-type-settings-place' => 'edit.php?post_type=place',
            'mun-post-type-settings-news'  => 'edit.php?post_type=news',
        ], $parentSlugs(true));
        $this->assertSame('edit.php?post_type=page', $parentSlugs(false)['mun-post-type-settings-page'], 'The settings of an inactive plugin are ignored.');
    }

    #[TestDox('the post types of the theme are read once per registration')]
    public function testReadsThemePostTypesOnce(): void
    {
        $calls = 0;
        $pages = $this->pages(
            postTypes: [$this->postType('event', true), $this->postType('place', true)],
            themePostTypes: function () use (&$calls) {
                $calls++;
                return ['event'];
            },
        );

        $pages->registerPages();

        $this->assertSame(1, $calls);
    }

    #[TestDox('built in post types other than posts and pages, and the internal post types of ACF, never get a settings page')]
    public function testSkipsBuiltInAndAcfPostTypes(): void
    {
        $acfService = new FakeAcfService();
        $postTypes  = ['attachment', 'wp_block', 'wp_navigation', 'acf-field-group', 'acf-post-type', 'acf-taxonomy', 'acf-ui-options-page'];
        $pages      = $this->pages(
            acfService: $acfService,
            settings: array_fill_keys($postTypes, ['schema_type' => 'Thing']),
            postTypes: [
                $this->postType('attachment', true, builtin: true),
                $this->postType('wp_block', 'edit.php?post_type=wp_block', builtin: true),
                $this->postType('wp_navigation', true, builtin: true),
                $this->postType('acf-field-group', 'edit.php?post_type=acf-field-group'),
                $this->postType('acf-post-type', true),
                $this->postType('acf-taxonomy', true),
                $this->postType('acf-ui-options-page', true),
            ],
            themePostTypes: $postTypes,
        );

        $pages->registerPages();

        $this->assertArrayNotHasKey('addOptionsSubPage', $acfService->methodCalls);
    }

    #[TestDox('the field group is shown on the settings page of every post type, and nowhere else')]
    public function testMatchLocation(): void
    {
        $pages = $this->pages();
        $rule  = ['param' => 'options_page', 'operator' => '==', 'value' => PostTypeSettingsFields::LOCATION_VALUE];

        $this->assertTrue($pages->matchLocation(false, $rule, ['options_page' => 'mun-post-type-settings-event']));
        $this->assertFalse($pages->matchLocation(false, $rule, ['options_page' => 'acf-options-theme-options']));
        $this->assertFalse($pages->matchLocation(false, $rule, []));
        $this->assertTrue($pages->matchLocation(false, ['operator' => '!='] + $rule, ['options_page' => 'other']));
        $this->assertTrue($pages->matchLocation(true, ['value' => 'other'] + $rule, ['options_page' => 'other']));
    }

    #[TestDox('the settings pages of posts and pages only show the dates and easy reading, and the taxonomies')]
    public function testFilterFieldsOfBuiltInPostTypes(): void
    {
        $pages  = $this->pages(themePostTypes: ['event']);
        $group  = PostTypeSettingsFields::FIELD_GROUP_KEY;
        $fields = [
            ['key' => PostTypeSettingsFields::GENERAL_TAB_KEY, 'name' => '', 'type' => 'tab', 'parent' => $group],
            ['key' => 'schema', 'name' => 'schema_type', 'parent' => $group],
            ['key' => 'published', 'name' => 'show_date_published', 'parent' => $group],
            ['key' => 'updated', 'name' => 'show_date_updated', 'parent' => $group],
            ['key' => 'easy', 'name' => 'easy_reading', 'parent' => $group],
            ['key' => 'age', 'name' => 'display_age_notification_on_posts', 'parent' => $group],
            ['key' => PostTypeSettingsFields::POST_TYPE_TAB_KEY, 'name' => '', 'type' => 'tab', 'parent' => $group],
            ['key' => 'slug', 'name' => 'slug', 'parent' => $group],
            ['key' => PostTypeSettingsFields::TAXONOMIES_TAB_KEY, 'name' => '', 'type' => 'tab', 'parent' => $group],
            ['key' => PostTypeSettingsFields::TAXONOMY_FIELDS['taxonomies'], 'name' => 'taxonomies', 'parent' => $group],
            ['key' => 'import', 'name' => '', 'type' => 'tab', 'parent' => $group],
            ['key' => 'source', 'name' => 'source_type', 'parent' => $group],
            ['key' => 'filters', 'name' => 'filters', 'parent' => $group],
            ['key' => 'other', 'name' => 'schema_type', 'parent' => 'group_other'],
        ];

        foreach (['mun_post_type_post', 'mun_post_type_page'] as $postId) {
            $this->assertSame(
                [PostTypeSettingsFields::GENERAL_TAB_KEY, 'published', 'updated', 'easy', PostTypeSettingsFields::TAXONOMIES_TAB_KEY, PostTypeSettingsFields::TAXONOMY_FIELDS['taxonomies'], 'other'],
                array_column($pages->filterFields($fields, $postId), 'key'),
                $postId
            );
        }

        $this->assertSame($fields, $pages->filterFields($fields, 'mun_post_type_event'));
        $this->assertSame($fields, $pages->filterFields($fields, 'options'));
        $this->assertSame($fields, $pages->filterFields($fields, 12));
    }

    #[TestDox('only post types of the theme have the Post type tab and the age notification')]
    public function testFilterFieldsOfPluginPostTypes(): void
    {
        $pages  = $this->pages(themePostTypes: ['event']);
        $group  = PostTypeSettingsFields::FIELD_GROUP_KEY;
        $fields = [
            ['key' => 'schema', 'name' => 'schema_type', 'parent' => $group],
            ['key' => 'age', 'name' => 'display_age_notification_on_posts', 'parent' => $group],
            ['key' => 'days', 'name' => 'post_age_days', 'parent' => $group],
            ['key' => PostTypeSettingsFields::POST_TYPE_TAB_KEY, 'name' => '', 'type' => 'tab', 'parent' => $group],
            ...array_map(
                fn($name) => ['key' => $name, 'name' => $name, 'parent' => $group],
                PostTypeSettingsFields::REGISTRATION_FIELDS
            ),
            ['key' => 'source', 'name' => 'source_type', 'parent' => $group],
            ['key' => 'other', 'name' => 'slug', 'parent' => 'group_other'],
        ];

        $this->assertSame(['schema', 'source', 'other'], array_column($pages->filterFields($fields, 'mun_post_type_plugin'), 'key'));
        $this->assertSame($fields, $pages->filterFields($fields, 'mun_post_type_event'));
    }

    #[TestDox('a setting that has not been saved on the settings page is loaded from the repository, before the default value')]
    public function testLoadUnsavedValue(): void
    {
        $pages = $this->pages(
            settings: ['event' => ['schema_type' => 'Event', 'show_date_updated' => '1']],
            options: ['mun_post_type_event_show_date_updated' => '0'],
        );

        $this->assertSame('Event', $pages->loadUnsavedValue(null, 'mun_post_type_event', ['name' => 'schema_type']));
        $this->assertNull($pages->loadUnsavedValue(null, 'mun_post_type_event', ['name' => 'show_date_updated']), 'A saved setting is loaded by ACF.');
        $this->assertNull($pages->loadUnsavedValue(null, 'mun_post_type_event', ['name' => 'easy_reading']), 'ACF loads the default value.');
        $this->assertNull($pages->loadUnsavedValue(null, 'mun_post_type_place', ['name' => 'schema_type']));
        $this->assertNull($pages->loadUnsavedValue(null, 'options', ['name' => 'schema_type']));
        $this->assertNull($pages->loadUnsavedValue(null, 12, ['name' => 'schema_type']));
        $this->assertNull($pages->loadUnsavedValue(null, 'mun_post_type_event', ['name' => '']));
        $this->assertSame('Other', $pages->loadUnsavedValue('Other', 'mun_post_type_event', ['name' => 'schema_type']));
    }

    #[TestDox('pages are registered last on init, after post types')]
    public function testAddHooks(): void
    {
        $wpService = new FakeWpService(['addAction' => true, 'addFilter' => true]);

        (new PostTypeSettingsPages(new FakePostTypeSettingsRepository(), $wpService, new FakeAcfService()))->addHooks();

        $this->assertSame('init', $wpService->methodCalls['addAction'][0][0]);
        $this->assertSame(PHP_INT_MAX, $wpService->methodCalls['addAction'][0][2]);
        $this->assertSame(
            ['acf/location/rule_match/options_page', 'acf/pre_load_value', 'acf/pre_render_fields'],
            array_column($wpService->methodCalls['addFilter'], 0)
        );
    }

    private function pages(
        array $postTypes = [],
        array $settings = [],
        ?FakeAcfService $acfService = null,
        array $options = [],
        array|\Closure $themePostTypes = [],
        bool $isNestedPagesActive = false,
        array $taxonomyPostTypes = [],
    ): PostTypeSettingsPages {
        $wpService = new FakeWpService([
            'getPostTypes' => fn() => $postTypes,
            '__'           => fn($text) => $text,
            'getOption'    => fn($name, $default = false) => $options[$name] ?? $default,
        ]);

        return new PostTypeSettingsPages(
            new FakePostTypeSettingsRepository($settings),
            $wpService,
            $acfService ?? new FakeAcfService(),
            $themePostTypes instanceof \Closure ? $themePostTypes : static fn () => $themePostTypes,
            static fn () => $isNestedPagesActive,
            static fn () => $taxonomyPostTypes,
        );
    }

    private function postType(string $name, bool|string $showInMenu, bool $builtin = false): object
    {
        return (object) [
            'name'         => $name,
            'label'        => ucfirst($name) . 's',
            'labels'       => (object) ['name' => ucfirst($name) . 's'],
            'show_in_menu' => $showInMenu,
            '_builtin'     => $builtin,
        ];
    }
}
