<?php

declare(strict_types=1);

namespace ComponentLibrary\Analyzer;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/analyze-component-usage.php';

class ComponentDiscoveryTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestDox('it discovers component slugs from the component directory')]
    public function testDiscoverSlugsReturnsArrayOfSlugs(): void
    {
        $componentPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Component' . DIRECTORY_SEPARATOR;
        $discovery = new ComponentDiscovery($componentPath);

        $slugs = $discovery->discoverSlugs();

        $this->assertIsArray($slugs);
        $this->assertNotEmpty($slugs);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it finds known components like button, card, and icon')]
    public function testDiscoverSlugsContainsKnownComponents(): void
    {
        $componentPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Component' . DIRECTORY_SEPARATOR;
        $discovery = new ComponentDiscovery($componentPath);

        $slugs = $discovery->discoverSlugs();

        $this->assertContains('button', $slugs);
        $this->assertContains('card', $slugs);
        $this->assertContains('icon', $slugs);
        $this->assertContains('accordion', $slugs);
        $this->assertContains('typography', $slugs);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it finds card child area components')]
    public function testDiscoverSlugsContainsCardAreaComponents(): void
    {
        $componentPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Component' . DIRECTORY_SEPARATOR;
        $discovery = new ComponentDiscovery($componentPath);

        $slugs = $discovery->discoverSlugs();

        $this->assertContains('card__header', $slugs);
        $this->assertContains('card__image', $slugs);
        $this->assertContains('card__body', $slugs);
        $this->assertContains('card__floating', $slugs);
        $this->assertContains('card__footer', $slugs);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it returns sorted slugs')]
    public function testDiscoverSlugsReturnsSortedArray(): void
    {
        $componentPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Component' . DIRECTORY_SEPARATOR;
        $discovery = new ComponentDiscovery($componentPath);

        $slugs = $discovery->discoverSlugs();
        $sorted = $slugs;
        sort($sorted);

        $this->assertSame($sorted, $slugs);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it returns empty array for non-existent directory')]
    public function testDiscoverSlugsReturnsEmptyForInvalidPath(): void
    {
        $discovery = new ComponentDiscovery('/nonexistent/path');

        // glob returns false or empty array for non-existent paths
        $slugs = $discovery->discoverSlugs();

        $this->assertIsArray($slugs);
        $this->assertEmpty($slugs);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it returns empty array for directory with no components')]
    public function testDiscoverSlugsReturnsEmptyForEmptyDirectory(): void
    {
        $tempDir = sys_get_temp_dir() . '/component-test-empty-' . uniqid();
        mkdir($tempDir, 0755, true);

        $discovery = new ComponentDiscovery($tempDir);
        $slugs = $discovery->discoverSlugs();

        $this->assertIsArray($slugs);
        $this->assertEmpty($slugs);

        rmdir($tempDir);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it discovers a slug from a typed PHP configuration')]
    public function testDiscoverSlugsReadsTypedPhpConfig(): void
    {
        $tempDir = sys_get_temp_dir() . '/component-test-typed-' . uniqid();
        $componentDir = $tempDir . '/Typed';
        mkdir($componentDir, 0755, true);
        file_put_contents(
            $componentDir . '/config.php',
            <<<'PHP'
                <?php

                declare(strict_types=1);

                use ComponentLibrary\ComponentConfiguration\ComponentConfig;

                return new ComponentConfig(
                    slug: 'typed',
                    view: 'typed.blade.php',
                    data: \ComponentLibrary\Component\Hero\HeroData::class,
                );
                PHP,
        );

        $slugs = (new ComponentDiscovery($tempDir))->discoverSlugs();

        $this->assertSame(['typed'], $slugs);

        unlink($componentDir . '/config.php');
        rmdir($componentDir);
        rmdir($tempDir);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('it discovers a slug from an array-based PHP configuration')]
    public function testDiscoverSlugsReadsArrayPhpConfig(): void
    {
        $tempDir = sys_get_temp_dir() . '/component-test-array-' . uniqid();
        $componentDir = $tempDir . '/ArrayBased';
        mkdir($componentDir, 0755, true);
        file_put_contents(
            $componentDir . '/config.php',
            "<?php return ['slug' => 'array-based', 'view' => 'array-based.blade.php'];",
        );

        $slugs = (new ComponentDiscovery($tempDir))->discoverSlugs();

        $this->assertSame(['array-based'], $slugs);

        unlink($componentDir . '/config.php');
        rmdir($componentDir);
        rmdir($tempDir);
    }
}
