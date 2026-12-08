<?php

declare(strict_types=1);

namespace Municipio\AppMode;

use Municipio\AppMode\Settings\AppSettingsInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class AppManifestTest extends TestCase
{
    private ?EnqueueManagerInterface $enqueue = null;

    private function createSut(array $settings = [], bool $isAppMode = false): AppManifest
    {
        $values = array_merge([
            'isEnabled'     => true,
            'isInstallable' => true,
            'getAppName'    => 'Kulturkortet',
            'getStartUrl'   => 'https://kulturkortet.se/hem/',
            'getBarColor'   => 'secondary',
            'getIconId'     => 0,
        ], $settings);

        $appSettings = $this->createMock(AppSettingsInterface::class);
        foreach ($values as $method => $value) {
            $appSettings->method($method)->willReturn($value);
        }

        $wpService = new FakeWpService([
            'addAction'                => true,
            'applyFilters'             => fn($hook, $value) => $hook === 'Municipio/AppMode/isActive' ? $isAppMode : $value,
            'homeUrl'                  => fn($path = '') => 'https://kulturkortet.se' . $path,
            'restUrl'                  => fn($path = '') => 'https://kulturkortet.se/wp-json/' . $path,
            'addQueryArg'              => fn($key, $value, $url) => $url . '?' . $key . '=' . $value,
            'getBloginfo'              => fn($show = '') => $show === 'language' ? 'sv-SE' : 'Kulturkortet.se',
            'getThemeMod'              => fn($name) => $name === 'color_palette_secondary' ? ['base' => '#eb5e5b'] : ['base' => '#0f0f10'],
            'getOption'                => fn($name, $default = false) => $name === 'site_icon' ? 7 : $default,
            // Site icon (7) is 152 px; the app icon (42) exists in every size.
            'wpGetAttachmentImageSrc'  => fn($id, $size) => $id === 7
                ? ['https://kulturkortet.se/site-icon-152.png', 152, 152, false]
                : ["https://media.example/app-icon-{$size[0]}.png", $size[0], $size[1], true],
            'escUrl'                   => fn($url) => $url,
            'escAttr'                  => fn($text) => $text,
        ]);

        $this->enqueue = $this->createMock(EnqueueManagerInterface::class);

        return new AppManifest($wpService, $appSettings, $this->enqueue);
    }

    #[TestDox('the short name is the one in the settings, or the name shortened to 12 characters')]
    public function testShortName(): void
    {
        $this->assertSame('Kulturkortet', $this->createSut()->getManifest()['short_name']);
        $this->assertSame('KK', $this->createSut(['getShortName' => 'KK'])->getManifest()['short_name']);
        $this->assertSame('Helsingborgs', $this->createSut(['getAppName' => 'Helsingborgs museer'])->getManifest()['short_name']);
    }

    #[TestDox('the manifest opens the start page in app mode, standalone, in the app bar colour')]
    public function testManifest(): void
    {
        $manifest = $this->createSut()->getManifest();

        $this->assertSame('Kulturkortet', $manifest['name']);
        $this->assertSame('/hem/?app=1', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#eb5e5b', $manifest['theme_color']);
        $this->assertSame([], $manifest['icons'], 'A 152 px site icon is too small to declare');
    }

    #[TestDox('uses the app icon from the settings and the primary colour when chosen')]
    public function testAppIconAndColor(): void
    {
        $manifest = $this->createSut(['getIconId' => 42, 'getBarColor' => 'primary'])->getManifest();

        $this->assertSame(['192x192', '512x512'], array_column($manifest['icons'], 'sizes'));
        $this->assertSame('https://media.example/app-icon-512.png', $manifest['icons'][1]['src']);
        $this->assertSame('#0f0f10', $manifest['theme_color']);
    }

    #[TestDox('passes the manifest address to the install script in a meta tag, without an inline script')]
    public function testHeadTags(): void
    {
        ob_start();
        $this->createSut()->printHeadTags();
        $html = ob_get_clean();

        $this->assertStringContainsString('<meta name="municipio-app-manifest" content="https://kulturkortet.se/wp-json/municipio/v1/app-manifest">', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<link rel="manifest"', $html, 'Added by the script, on phones and tablets only');
        $this->assertStringNotContainsString('apple-touch-icon', $html, 'WordPress prints the site icon itself');
    }

    #[TestDox('enqueues the install script only while the app is installable')]
    public function testEnqueueAssets(): void
    {
        $sut = $this->createSut();
        $this->enqueue->expects($this->once())->method('add')->with('js/app-install.js');
        $sut->enqueueAssets();

        $sut = $this->createSut(['isInstallable' => false]);
        $this->enqueue->expects($this->never())->method('add');
        $sut->enqueueAssets();
    }

    #[TestDox('lists all sizes of an icon that has no smaller copies')]
    public function testSameImageInSeveralSizes(): void
    {
        $wpService = new FakeWpService([
            'homeUrl'                 => fn($path = '') => 'https://kulturkortet.se' . $path,
            'addQueryArg'             => fn($key, $value, $url) => $url . '?' . $key . '=' . $value,
            'applyFilters'            => fn($hook, $value) => $value,
            'getBloginfo'             => 'Kulturkortet',
            'getThemeMod'             => [],
            'getOption'               => 0,
            'wpGetAttachmentImageSrc' => fn($id, $size) => ['https://media.example/icon.png', $size[0], $size[1], false],
        ]);
        $settings = $this->createMock(AppSettingsInterface::class);
        $settings->method('getIconId')->willReturn(42);

        $icons = (new AppManifest($wpService, $settings, $this->createMock(EnqueueManagerInterface::class)))->getManifest()['icons'];

        $this->assertSame([['src' => 'https://media.example/icon.png', 'sizes' => '192x192 512x512', 'type' => 'image/png', 'purpose' => 'any']], $icons);
    }

    #[TestDox('prints an apple-touch-icon for a separate app icon')]
    public function testAppleTouchIconForAppIcon(): void
    {
        ob_start();
        $this->createSut(['getIconId' => 42])->printHeadTags();

        $this->assertStringContainsString('<link rel="apple-touch-icon" href="https://media.example/app-icon-180.png">', ob_get_clean());
    }

    #[TestDox('in app mode it sets the theme colour')]
    public function testHeadTagsInAppMode(): void
    {
        ob_start();
        $this->createSut([], true)->printHeadTags();
        $html = ob_get_clean();

        $this->assertStringContainsString('<meta name="theme-color" content="#eb5e5b">', $html);
    }

    #[TestDox('prints nothing when the app is not installable')]
    public function testDisabled(): void
    {
        foreach ([['isInstallable' => false], ['isEnabled' => false]] as $settings) {
            ob_start();
            $this->createSut($settings)->printHeadTags();
            $this->assertSame('', ob_get_clean());
        }
    }
}
