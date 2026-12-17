<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V73;

use PHPUnit\Framework\TestCase;
use WpService\Contracts\GetThemeMod;
use WpService\Contracts\SetThemeMod;
use WpService\Contracts\RemoveThemeMod;

class Version73Test extends TestCase
{
    public function testMigratesAppearanceWithoutChangingOtherDesignStateAndRunsOnlyOnce(): void
    {
        $original = [
            'token' => ['--base' => '8px'],
            '_dark' => ['--color--surface' => '#111111'],
            'component' => ['scope:s-footer' => ['footer' => ['--c-footer--columns-count' => '3']]],
        ];
        $service = $this->service([
            'tokens' => json_encode($original),
            'hero_animation' => 'animation-type-kenny',
            'hero_text_align' => 'right',
            'hero_content_align_vertical' => 'top',
            'hero_content_align_horizontal' => 'right',
            'hero_content_bg_color' => '#123456',
            'hero_contrast_color' => '#ffffff',
            'hero_content_apply_shadows' => '0',
            'hero_content_apply_rounded_corners' => true,
        ]);
        $migration = new Version73($service, static fn(string $color): array => ['background' => 'var(--color--primary)', 'contrast' => 'var(--color--primary-contrast)']);
        $migration->upgradeToVersion();
        $migration->upgradeToVersion();
        $tokens = json_decode($service->mods['tokens'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            '--c-hero--text-alignment' => 'right',
            '--c-hero--horizontal-alignment' => 'flex-end',
            '--c-hero--vertical-alignment' => 'flex-start',
            '--c-hero--image-animation' => 'ken-burns-animation 40s ease infinite',
            '--c-hero--shadow-enabled' => '0',
            '--c-hero--rounded-enabled' => '1',
            '--c-hero--content-background-enabled' => '1',
            '--c-hero--color--surface' => 'var(--color--primary)',
            '--c-hero--color--surface-contrast' => 'var(--color--primary-contrast)',
        ], $tokens['component']['__general__']['hero']);
        self::assertSame($original['token'], $tokens['token']);
        self::assertSame($original['_dark'], $tokens['_dark']);
        self::assertSame($original['component']['scope:s-footer'], $tokens['component']['scope:s-footer']);
        self::assertSame(1, $service->writes);
        self::assertCount(8, $service->removed);
        self::assertSame(['tokens'], array_keys($service->mods));
    }

    public function testDoesNotOverwriteExistingDesignChoicesOrTheirContrast(): void
    {
        $hero = [
            '--c-hero--content-background-enabled' => '0',
            '--c-hero--color--surface' => 'var(--color--primary)',
            '--c-hero--color--surface-contrast' => 'var(--color--primary-contrast)',
            '--c-hero--text-alignment' => 'left',
            '--c-hero--shadow-enabled' => '0',
        ];
        $service = $this->service([
            'tokens' => ['component' => ['__general__' => ['hero' => $hero]]],
            'hero_text_align' => 'right', 'hero_content_bg_color' => '#ff0000',
            'hero_contrast_color' => '#000000', 'hero_content_apply_shadows' => true,
        ]);
        (new Version73($service))->upgradeToVersion();
        self::assertSame($hero, $service->mods['tokens']['component']['__general__']['hero']);
        self::assertSame(0, $service->writes);
        self::assertCount(4, $service->removed);
    }

    public function testEmptyBackgroundAndNoAnimationBecomeExplicitOffValues(): void
    {
        $service = $this->service(['hero_content_bg_color' => '', 'hero_contrast_color' => '#eeeeee', 'hero_animation' => '']);
        (new Version73($service))->upgradeToVersion();
        $hero = json_decode($service->mods['tokens'], true)['component']['__general__']['hero'];
        self::assertSame('0', $hero['--c-hero--content-background-enabled']);
        self::assertSame('none', $hero['--c-hero--image-animation']);
        self::assertArrayNotHasKey('--c-hero--color--alpha-contrast', $hero);
        self::assertArrayNotHasKey('--c-hero--color--surface', $hero);
    }

    public function testInfersPaletteContrastWhenNoExplicitLegacyContrastExists(): void
    {
        $service = $this->service(['hero_content_bg_color' => 'var(--color--primary)']);
        (new Version73($service, static fn(string $color): array => ['background' => 'var(--color--primary)', 'contrast' => 'var(--color--primary-contrast)']))->upgradeToVersion();
        $hero = json_decode($service->mods['tokens'], true)['component']['__general__']['hero'];
        self::assertSame('var(--color--primary-contrast)', $hero['--c-hero--color--surface-contrast']);
    }

    public function testInvalidTokenDataRetainsLegacySettings(): void
    {
        $service = $this->service(['tokens' => '{broken', 'hero_text_align' => 'right']);
        try {
            (new Version73($service))->upgradeToVersion();
            self::fail('Invalid design data must not be overwritten.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('invalid', $exception->getMessage());
        }
        self::assertSame(0, $service->writes);
        self::assertSame([], $service->removed);
        self::assertSame('right', $service->mods['hero_text_align']);
    }

    public function testFailedWriteRetainsLegacySettingsForRetry(): void
    {
        $service = $this->service(['hero_text_align' => 'center'], true);
        try {
            (new Version73($service))->upgradeToVersion();
            self::fail('A failed save must stop the upgrade.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('retained', $exception->getMessage());
        }
        self::assertSame([], $service->removed);
        self::assertSame('center', $service->mods['hero_text_align']);
    }

    public function testDoesNotSeedOverridesForSitesWithoutLegacySettings(): void
    {
        $service = $this->service([]);
        (new Version73($service))->upgradeToVersion();
        self::assertSame(0, $service->writes);
        self::assertSame([], $service->mods);
    }

    private function service(array $mods, bool $failWrite = false): GetThemeMod&SetThemeMod&RemoveThemeMod
    {
        return new class ($mods, $failWrite) implements GetThemeMod, SetThemeMod, RemoveThemeMod {
            public int $writes = 0;
            public array $removed = [];
            public function __construct(public array $mods, private bool $failWrite) {}
            public function getThemeMod(string $name, mixed $defaultValue = false): mixed
            {
                return $this->mods[$name] ?? $defaultValue;
            }
            public function setThemeMod(string $name, mixed $value): bool
            {
                $this->writes++;
                if ($this->failWrite) return false;
                $this->mods[$name] = $value;
                return true;
            }
            public function removeThemeMod(string $name): void
            {
                $this->removed[] = $name;
                unset($this->mods[$name]);
            }
        };
    }
}
