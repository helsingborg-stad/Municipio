<?php

declare(strict_types=1);

namespace Municipio\Upgrade;

use AcfService\Implementations\FakeAcfService;
use Municipio\Upgrade\Palette\PopulateUsedColors;
use Municipio\Upgrade\V64\Version64;
use Municipio\Upgrade\V65\Version65;
use Municipio\Upgrade\V70\Version70;
use Municipio\Upgrade\V71\Version71;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostContentCompatibilityTest extends TestCase
{
    public static function migrations(): iterable
    {
        yield 'palette discovery' => [PopulateUsedColors::class];
        yield 'version 64' => [Version64::class];
        yield 'version 65' => [Version65::class];
        yield 'version 70' => [Version70::class];
        yield 'version 71' => [Version71::class];
    }

    #[DataProvider('migrations')]
    public function testNumericPostContentDoesNotBreakMigrations(string $migrationClass): void
    {
        $wp = $this->runMigration($migrationClass, 42);

        static::assertCount(1, $wp->methodCalls['getPostField']);
        static::assertArrayNotHasKey('wpUpdatePost', $wp->methodCalls);
    }

    #[DataProvider('migrations')]
    public function testArrayPostContentStillFailsExplicitly(string $migrationClass): void
    {
        $this->expectException(\TypeError::class);
        $this->runMigration($migrationClass, ['invalid']);
    }

    private function runMigration(string $migrationClass, int|array $content): FakeWpService
    {
        $wp = new FakeWpService([
            'getOption' => false,
            'getThemeMod' => '{}',
            'getPostTypes' => ['page'],
            'getPosts' => static fn(array $args): array => $args['post_type'] === ['page'] ? [12] : [],
            'getPostField' => $content,
            'updateOption' => true,
        ]);
        $acf = new FakeAcfService();

        $migration = match ($migrationClass) {
            PopulateUsedColors::class, Version64::class => new $migrationClass($wp, $acf),
            default => new $migrationClass($wp),
        };
        if ($migration instanceof PopulateUsedColors) {
            $migration->run();
            return $wp;
        }

        $migration->upgradeToVersion();
        return $wp;
    }
}
