<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use AcfService\Implementations\FakeAcfService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostTypeSettingsPagesTest extends TestCase
{
    #[TestDox('a settings page is added to the admin menu of posts, pages and the post types of the theme, and of other post types with settings')]
    public function testRegistersPages(): void
    {
        $acfService = new FakeAcfService();
        $pages      = $this->pages(
            acfService: $acfService,
            settings: ['plugin-with-settings' => ['schema_type' => 'Thing'], 'mod-text' => ['easy_reading' => '1'], 'attachment' => ['show_date_updated' => '1']],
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
                $this->postType('plugin-with-settings', 'tools.php'),
                $this->postType('mod-text', 'modularity'),
                $this->postType('mod-image', 'modularity'),
            ],
            themePostTypes: ['event', 'under-pages', 'nested-pages', 'hidden'],
        );

        $pages->registerPages();

        $registered = array_column(array_column($acfService->methodCalls['addOptionsSubPage'], 0), null, 'menu_slug');
        $this->assertSame(
            [
                'mun-post-type-settings-post',
                'mun-post-type-settings-page',
                'mun-post-type-settings-attachment',
                'mun-post-type-settings-event',
                'mun-post-type-settings-under-pages',
                'mun-post-type-settings-nested-pages',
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
        $this->assertSame('upload.php', $registered['mun-post-type-settings-attachment']['parent_slug']);
        $this->assertSame('Attachments settings', $registered['mun-post-type-settings-attachment']['menu_title']);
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

    #[TestDox('attachments without settings get no settings page')]
    public function testSkipsAttachmentsWithoutSettings(): void
    {
        $acfService = new FakeAcfService();
        $pages      = $this->pages(acfService: $acfService, postTypes: [$this->postType('attachment', true, builtin: true)]);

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
            ['acf/location/rule_match/options_page', 'acf/pre_load_value'],
            array_column($wpService->methodCalls['addFilter'], 0)
        );
    }

    private function pages(
        array $postTypes = [],
        array $settings = [],
        ?FakeAcfService $acfService = null,
        array $options = [],
        array|\Closure $themePostTypes = [],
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
