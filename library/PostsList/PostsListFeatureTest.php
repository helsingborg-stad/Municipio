<?php

namespace Municipio\PostsList {
    if (!function_exists(__NAMESPACE__ . '\\apply_filters')) {
        /**
         * Test double for the filter Municipio/PostsList/viewPaths. The WordPress stubs return null, so
         * PostsListFeatureTest sets the filter's result; without one the value passes through unchanged.
         */
        function apply_filters(string $hookName, mixed $value, mixed ...$args): mixed
        {
            $filter = \Municipio\PostsList\PostsListFeatureTest::$filters[$hookName] ?? null;

            return $filter === null ? $value : $filter($value, ...$args);
        }
    }
}

namespace Municipio\PostsList {

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\AddFilter;

class PostsListFeatureTest extends TestCase
{
    /** @var array<string, callable> Results of the filters, by hook name (see apply_filters above). */
    public static array $filters = [];

    protected function tearDown(): void
    {
        self::$filters = [];
    }

    #[TestDox('enable() adds the view path filter to ensure templates are found')]
    public function testEnableAddsViewPathFilter(): void
    {
        $wpService = new class implements AddFilter {
            public int $callCount      = 0;
            public array $receivedArgs = [];

            public function addFilter(string $hookName, callable $callback, int $priority = 10, int $acceptedArgs = 1): true
            {
                $this->callCount++;
                $this->receivedArgs = [$hookName, $callback, $priority, $acceptedArgs];
                return true;
            }
        };

        $postsListFeature = new PostsListFeature($wpService);
        $postsListFeature->enable();

        $this->assertEquals(1, $wpService->callCount);
        $this->assertEquals('Municipio/viewPaths', $wpService->receivedArgs[0]);
    }

    #[TestDox('getTemplateDir() returns the correct template directory path that contains views')]
    public function testGetTemplateDirReturnsCorrectPath(): void
    {
        $this->assertDirectoryExists(PostsListFeature::getTemplateDir());
        $this->assertGreaterThan(0, count(glob(PostsListFeature::getTemplateDir() . '/*.blade.php')));
    }

    #[TestDox('getViewPaths() returns the template directory when the filter Municipio/PostsList/viewPaths is not used')]
    public function testGetViewPathsReturnsTemplateDirByDefault(): void
    {
        $this->assertSame([PostsListFeature::getTemplateDir()], PostsListFeature::getViewPaths());
    }

    #[TestDox('getViewPaths() passes the template directory to the filter Municipio/PostsList/viewPaths and returns its paths in order')]
    public function testGetViewPathsReturnsFilteredPathsInOrder(): void
    {
        $received                                     = null;
        self::$filters['Municipio/PostsList/viewPaths'] = static function (array $paths) use (&$received): array {
            $received = $paths;
            return ['/app-mode/views', ...$paths];
        };

        $this->assertSame(['/app-mode/views', PostsListFeature::getTemplateDir()], PostsListFeature::getViewPaths());
        $this->assertSame([PostsListFeature::getTemplateDir()], $received);
    }

    #[TestDox('getViewPaths() returns a list even when the filter returns paths with keys')]
    public function testGetViewPathsReturnsAList(): void
    {
        self::$filters['Municipio/PostsList/viewPaths'] = static fn (): array => ['app' => '/app-mode/views', 'default' => PostsListFeature::getTemplateDir()];

        $this->assertSame(['/app-mode/views', PostsListFeature::getTemplateDir()], PostsListFeature::getViewPaths());
    }

    #[TestDox('getViewPaths() falls back to the template directory when the filter returns no paths or not an array')]
    public function testGetViewPathsFallsBackToTemplateDir(): void
    {
        foreach ([[], null, '/app-mode/views'] as $filtered) {
            self::$filters['Municipio/PostsList/viewPaths'] = static fn (): mixed => $filtered;

            $this->assertSame([PostsListFeature::getTemplateDir()], PostsListFeature::getViewPaths());
        }
    }
}
}
