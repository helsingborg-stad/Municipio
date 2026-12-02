<?php

declare(strict_types=1);

namespace Municipio\Integrations\Component;

use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class IconCustomizerTest extends TestCase
{
    public function testRegistersTheIconDataFilter(): void
    {
        $wpService = new FakeWpService(['addFilter' => true]);

        (new IconCustomizer($wpService))->addHooks();

        static::assertSame(
            'ComponentLibrary/Component/Icon/Data',
            $wpService->methodCalls['addFilter'][0][0],
        );
    }

    public function testAppliesSelectedCustomizerIconVariantAndWeight(): void
    {
        $wpService = new FakeWpService([
            'getCurrentBlogId' => 1,
            'getThemeMod' => fn(string $setting): string => match ($setting) {
                'icon_style' => 'sharp',
                'icon_weight' => '600',
                default => '',
            },
        ]);

        $data = (new IconCustomizer($wpService))->applyIconSettings(['icon' => 'home']);

        static::assertSame('sharp', $data['variant']);
        static::assertSame(600, $data['weight']);
    }

    public function testFallsBackToComponentLibraryDefaultsForInvalidSettings(): void
    {
        $wpService = new FakeWpService([
            'getCurrentBlogId' => 1,
            'getThemeMod' => fn(): string => 'invalid',
        ]);

        $data = (new IconCustomizer($wpService))->applyIconSettings(['icon' => 'home']);

        static::assertSame('outlined', $data['variant']);
        static::assertSame(400, $data['weight']);
    }

    public function testReadsThemeModsOncePerBlog(): void
    {
        $wpService = new FakeWpService([
            'getCurrentBlogId' => 1,
            'getThemeMod' => fn(string $setting): string => $setting === 'icon_style' ? 'rounded' : '200',
        ]);
        $customizer = new IconCustomizer($wpService);

        $customizer->applyIconSettings(['icon' => 'home']);
        $data = $customizer->applyIconSettings(['icon' => 'search']);

        static::assertSame('rounded', $data['variant']);
        static::assertSame(200, $data['weight']);
        static::assertCount(2, $wpService->methodCalls['getThemeMod']);
    }
}
