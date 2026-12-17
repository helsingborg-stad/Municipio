<?php

declare(strict_types=1);

namespace ComponentLibrary {
    if (!function_exists(__NAMESPACE__ . '\\apply_filters')) {
        /**
         * Pass-through test double. The WordPress stubs return null, which
         * prevents ComponentLibrary\Init from resolving its view paths.
         */
        function apply_filters(string $hookName, mixed $value): mixed
        {
            return $value;
        }
    }
}

namespace Municipio\Helper {

use Municipio\Styleguide\ComponentAssets\WordPressAssetEnqueuer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class ComponentBladeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        ComponentBladeService::clear();
        WordPressAssetEnqueuer::setInstance($this->createEnqueuer());
    }

    protected function tearDown(): void
    {
        ComponentBladeService::clear();
        WordPressAssetEnqueuer::setInstance(null);
    }

    #[TestDox('create() reuses the engine for the same view paths and asset enqueuer')]
    public function testReusesEngineForSameViewPathsAndEnqueuer(): void
    {
        $first  = ComponentBladeService::create([]);
        $second = ComponentBladeService::create([]);

        static::assertSame($first, $second);
    }

    #[TestDox('create() builds a separate engine for different view paths')]
    public function testBuildsSeparateEngineForDifferentViewPaths(): void
    {
        $withoutPaths = ComponentBladeService::create([]);
        $withPaths    = ComponentBladeService::create([sys_get_temp_dir()]);

        static::assertNotSame($withoutPaths, $withPaths);
    }

    #[TestDox('create() builds a separate engine for a different asset enqueuer')]
    public function testBuildsSeparateEngineForDifferentEnqueuer(): void
    {
        $first = ComponentBladeService::create([]);

        WordPressAssetEnqueuer::setInstance($this->createEnqueuer());
        $second = ComponentBladeService::create([]);

        static::assertNotSame($first, $second);
    }

    private function createEnqueuer(): WordPressAssetEnqueuer
    {
        return new WordPressAssetEnqueuer(
            $this->createMock(EnqueueManagerInterface::class),
            new FakeWpService(),
            sys_get_temp_dir(),
        );
    }
}
}
