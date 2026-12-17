<?php

declare(strict_types=1);

namespace Municipio\AppMode\Settings;

use AcfService\Implementations\FakeAcfService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AppSettingsPageTest extends TestCase
{
    private function createSut(string $startUrl): AppSettingsPage
    {
        $settings = $this->createMock(AppSettingsInterface::class);
        $settings->method('getStartUrl')->willReturn($startUrl);

        return new AppSettingsPage(
            new FakeWpService([
                '__'          => fn($text) => $text,
                'addQueryArg' => fn($key, $value, $url) => $url . '?' . $key . '=' . $value,
                'homeUrl'     => fn($path = '') => 'https://kulturkortet.se' . $path,
                'escUrl'      => fn($url) => $url,
                'escHtml'     => fn($text) => $text,
            ]),
            new FakeAcfService([]),
            $settings,
        );
    }

    #[TestDox('shows the start page with ?app=1 as the link for the app and a preview link')]
    public function testAppLink(): void
    {
        $message = $this->createSut('https://kulturkortet.se/hem/')->loadAppLink(['type' => 'message'])['message'];

        $this->assertStringContainsString('<code>https://kulturkortet.se/hem/?app=1</code>', $message);
        $this->assertStringContainsString('href="https://kulturkortet.se/hem/?app=1" target="_blank"', $message);
    }

    #[TestDox('uses the home page when no start page is set')]
    public function testAppLinkWithoutStartPage(): void
    {
        $this->assertStringContainsString('<code>https://kulturkortet.se/?app=1</code>', $this->createSut('')->loadAppLink([])['message']);
    }
}
