<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class LegacyPostTypeListSettingsTest extends TestCase
{
    #[TestDox('each post type in a list gets the setting of that list turned on')]
    public function testListsBecomeSettings(): void
    {
        $settings = (new LegacyPostTypeListSettings($this->service([
            'options_show_date_published'    => '',
            'options_show_date_updated'      => ['post', 'page', ''],
            'options_easy_reading_posttypes' => ['page', 42],
        ])))->get();

        $this->assertSame([
            'post' => ['show_date_updated' => '1'],
            'page' => ['show_date_updated' => '1', 'easy_reading' => '1'],
        ], $settings);
    }

    #[TestDox('option names include the lists and their field key references')]
    public function testGetOptionNames(): void
    {
        $names = (new LegacyPostTypeListSettings($this->service([])))->getOptionNames();

        $this->assertContains('options_easy_reading_posttypes', $names);
        $this->assertContains('_options_show_date_published', $names);
        $this->assertCount(6, $names);
    }

    private function service(array $options): FakeWpService
    {
        return new FakeWpService(['getOption' => fn($name, $default = false) => $options[$name] ?? $default]);
    }
}
