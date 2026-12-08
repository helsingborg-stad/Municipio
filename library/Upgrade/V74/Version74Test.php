<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V74;

use PHPUnit\Framework\TestCase;
use WpService\Contracts\GetThemeMod;
use WpService\Contracts\SetThemeMod;

class Version74Test extends TestCase
{
    public function testReplacesLiteralColorsAndAliasesInAllScopesAndSchemes(): void
    {
        $hero = [
            '--c-hero--color--surface' => '#123456',
            '--c-hero--color--surface-contrast' => '#ffffff',
            '--c-hero--content-text-color' => '#f00',
            '--c-hero--background-color' => '#eee',
            '--c-hero--shadow-color' => 'rgba(0,0,0,0.2)',
            '--c-hero--height-multiplier' => '1.5',
        ];
        $tokens = [
            'token' => ['--color--primary' => '#123456'],
            'component' => ['__general__' => ['hero' => $hero, 'button' => ['--c-button--space' => 2]], 'scope:s-hero' => ['hero' => $hero]],
            'componentSchemes' => ['dark' => ['__general__' => ['hero' => $hero]]],
        ];
        $service = $this->service($tokens);
        $migration = new Version74($service, $this->resolver());
        $migration->upgradeToVersion();
        $migration->upgradeToVersion();
        self::assertSame(1, $service->writes);
        foreach ([$service->tokens['component']['__general__']['hero'], $service->tokens['component']['scope:s-hero']['hero'], $service->tokens['componentSchemes']['dark']['__general__']['hero']] as $values) {
            self::assertSame('var(--color--primary)', $values['--c-hero--color--surface']);
            self::assertSame('var(--color--primary-contrast)', $values['--c-hero--color--surface-contrast']);
            self::assertSame('var(--color--primary)', $values['--c-hero--color--alpha']);
            self::assertSame('var(--color--primary)', $values['--c-hero--shadow-palette']);
            self::assertArrayNotHasKey('--c-hero--content-text-color', $values);
            self::assertArrayNotHasKey('--c-hero--background-color', $values);
            self::assertArrayNotHasKey('--c-hero--shadow-color', $values);
            self::assertSame('1.5', $values['--c-hero--height-multiplier']);
        }
        self::assertSame($tokens['token'], $service->tokens['token']);
        self::assertSame($tokens['component']['__general__']['button'], $service->tokens['component']['__general__']['button']);
    }

    public function testKeepsPalettePairsAndRemovesStandaloneContrastOverrides(): void
    {
        $service = $this->service(['component' => ['__general__' => ['hero' => [
            '--c-hero--color--surface' => 'var(--color--secondary)',
            '--c-hero--color--surface-contrast' => '#000000',
            '--c-hero--color--alpha-contrast' => '#111111',
        ]]]]);
        (new Version74($service, $this->resolver()))->upgradeToVersion();
        $hero = $service->tokens['component']['__general__']['hero'];
        self::assertSame('var(--color--secondary)', $hero['--c-hero--color--surface']);
        self::assertSame('var(--color--secondary-contrast)', $hero['--c-hero--color--surface-contrast']);
        self::assertArrayNotHasKey('--c-hero--color--alpha-contrast', $hero);
    }

    public function testLeavesStoredDataUntouchedWhenPaletteResolutionFails(): void
    {
        $tokens = ['component' => ['__general__' => ['hero' => ['--c-hero--color--surface' => '#123456']]]];
        $service = $this->service($tokens);
        try {
            (new Version74($service, static fn(string $color) => null))->upgradeToVersion();
            self::fail('Unresolved palettes must stop the upgrade.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('palette', $exception->getMessage());
        }
        self::assertSame(0, $service->writes);
        self::assertSame($tokens, $service->tokens);
    }

    private function resolver(): \Closure
    {
        return static function (string $color): array {
            $base = preg_match('/^var\((--color--[a-z0-9-]+)\)$/', $color, $match) ? $match[1] : '--color--primary';
            return ['background' => 'var(' . $base . ')', 'contrast' => 'var(' . $base . '-contrast)'];
        };
    }

    private function service(array $tokens): GetThemeMod&SetThemeMod
    {
        return new class ($tokens) implements GetThemeMod, SetThemeMod {
            public int $writes = 0;
            public function __construct(public array $tokens) {}
            public function getThemeMod(string $name, mixed $defaultValue = false): mixed { return $this->tokens; }
            public function setThemeMod(string $name, mixed $value): bool {
                $this->writes++;
                $this->tokens = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
                return true;
            }
        };
    }
}
