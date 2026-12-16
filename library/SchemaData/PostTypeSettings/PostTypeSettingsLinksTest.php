<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostTypeSettingsLinksTest extends TestCase
{
    #[TestDox('a saved row links to the settings page of its post type')]
    public function testSavedRow(): void
    {
        $field = $this->links()->addLink(['prefix' => 'acf[field_56b347f3ffb6c][row-1]']);

        $this->assertSame('<a class="button" href="/mun-post-type-settings-event">Settings</a>', $field['message']);
    }

    #[TestDox('a row that is not saved has no link')]
    public function testUnsavedRows(): void
    {
        foreach (['acf[field_56b347f3ffb6c][row-2]', 'acf[field_56b347f3ffb6c][acfcloneindex]', ''] as $prefix) {
            $this->assertSame('Save to edit the settings.', $this->links()->addLink(['prefix' => $prefix])['message'], $prefix);
        }

        $this->assertFalse($this->links()->addLink(false));
    }

    private function links(): PostTypeSettingsLinks
    {
        $options = ['options_avabile_dynamic_post_types_1_post_type_name' => 'Event'];

        return new PostTypeSettingsLinks(new FakeWpService([
            'getOption'   => fn($name, $default = false) => $options[$name] ?? $default,
            'menuPageUrl' => fn($slug) => "/{$slug}",
            'escUrl'      => fn($url) => $url,
            'escHtml'     => fn($text) => $text,
            '__'          => fn($text) => $text,
        ]), strtolower(...));
    }
}
