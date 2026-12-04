<?php

declare(strict_types=1);

namespace Municipio\Controller\Navigation\Decorators\Menu;

use Municipio\Controller\Navigation\Cache\NavigationWpCache;
use Municipio\Controller\Navigation\Config\MenuConfig;
use Municipio\Controller\Navigation\Config\MenuConfigInterface;
use Municipio\Controller\Navigation\Helper\IsUserLoggedIn;
use Municipio\Controller\Navigation\MenuInterface;
use Municipio\Helper\CurrentPostId;
use Municipio\Helper\GetGlobal;
use Municipio\Helper\WpService;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use WpService\Implementations\FakeWpService;

class PageTreeAppendChildrenTest extends TestCase
{
    private mixed $originalCachedGlobals;
    private mixed $originalNavigationCache;
    private mixed $originalWpService;
    private mixed $originalIsUserLoggedIn;
    private int $originalPageId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalCachedGlobals = $this->getStaticPropertyValue(GetGlobal::class, 'cachedGlobals');
        $this->originalNavigationCache = $this->getStaticPropertyValue(NavigationWpCache::class, 'cache');
        $this->originalWpService = $this->getStaticPropertyValue(WpService::class, 'wpService');
        $this->originalIsUserLoggedIn = $this->getStaticPropertyValue(IsUserLoggedIn::class, 'isUserLoggedIn');
        $this->originalPageId = CurrentPostId::$pageId;

        $this->setStaticPropertyValue(GetGlobal::class, 'cachedGlobals', []);
        $this->setStaticPropertyValue(NavigationWpCache::class, 'cache', []);
        $this->setStaticPropertyValue(WpService::class, 'wpService', null);
        $this->setStaticPropertyValue(IsUserLoggedIn::class, 'isUserLoggedIn', null);
        CurrentPostId::$pageId = 0;
    }

    protected function tearDown(): void
    {
        $this->setStaticPropertyValue(GetGlobal::class, 'cachedGlobals', $this->originalCachedGlobals);
        $this->setStaticPropertyValue(NavigationWpCache::class, 'cache', $this->originalNavigationCache);
        $this->setStaticPropertyValue(WpService::class, 'wpService', $this->originalWpService);
        $this->setStaticPropertyValue(IsUserLoggedIn::class, 'isUserLoggedIn', $this->originalIsUserLoggedIn);
        CurrentPostId::$pageId = $this->originalPageId;

        parent::tearDown();
    }

    public function testBatchesChildChecksAndPreservesVisibilityAndMappedPostTypes(): void
    {
        $database = new PageTreeChildrenFakeWpdb([[10], ['school']]);
        $this->setUpNavigation(
            $database,
            false,
            [103, 107],
            [
                20 => 'school',
                21 => 'article',
                22 => 'hidden-school',
                23 => 'event',
                24 => 'school',
                25 => 'school',
            ],
        );
        $items = array_map(static fn(int $id): array => ['id' => $id], range(10, 875));
        $items[0]['id'] = '010';
        $items[] = ['id' => '025'];
        $service = new FakeWpService([
            'isPostTypeHierarchical' => static fn(string $postType): bool => $postType !== 'article',
        ]);
        $subject = new PageTreeAppendChildren($this->menu($items), $service);

        $result = $subject->getMenu();

        self::assertCount(2, $database->queries);
        self::assertStringContainsString('ID NOT IN(103, 107)', $database->queries[0]);
        self::assertStringContainsString("post_status = 'publish'", $database->queries[0]);
        $byId = array_column($result['items'], null, 'id');
        self::assertTrue($byId['010']['children']);
        self::assertFalse($byId[11]['children']);
        self::assertFalse($byId[12]['children']);
        self::assertFalse($byId[13]['children']);
        self::assertTrue($byId[20]['children']);
        self::assertFalse($byId[21]['children']);
        self::assertFalse($byId[22]['children']);
        self::assertFalse($byId[23]['children']);
        self::assertTrue($byId[24]['children']);
        self::assertTrue($byId[25]['children']);
        self::assertFalse($byId['025']['children']);
        self::assertFalse($byId[875]['children']);
    }

    public function testIncludesPrivateChildrenForLoggedInUsersAndRechecksChanges(): void
    {
        $database = new PageTreeChildrenFakeWpdb([[10], ['school']]);
        $this->setUpNavigation($database, true, [], [20 => 'school']);
        $subject = new PageTreeAppendChildren(
            $this->menu([['id' => 10], ['id' => 20]]),
            new FakeWpService(['isPostTypeHierarchical' => true]),
        );

        $first = $subject->getMenu();
        $database->setColumnResults([[], []]);
        $second = $subject->getMenu();

        self::assertTrue($first['items'][0]['children']);
        self::assertTrue($first['items'][1]['children']);
        self::assertFalse($second['items'][0]['children']);
        self::assertFalse($second['items'][1]['children']);
        self::assertCount(4, $database->queries);
        self::assertStringContainsString("post_status IN('publish', 'private')", $database->queries[0]);
    }

    public function testSkipsCachedAndPopulatedItemsAndKeepsCurrentPageFilter(): void
    {
        $database = new PageTreeChildrenFakeWpdb([]);
        $this->setUpNavigation($database, false, [], []);
        CurrentPostId::$pageId = 50;
        $subject = new PageTreeAppendChildren(
            $this->menu([
                ['id' => 10, 'isCached' => true, 'children' => false],
                ['id' => 11, 'children' => [['id' => 12]]],
                ['id' => 50],
            ]),
            new FakeWpService([
                'getPostType' => 'page',
                'applyFilters' => [['ID' => 77, 'post_title' => 'Translated']],
            ]),
        );

        $result = $subject->getMenu();

        self::assertCount(0, $database->queries);
        self::assertFalse($result['items'][0]['children']);
        self::assertSame([['id' => 12]], $result['items'][1]['children']);
        self::assertTrue($result['items'][2]['children']);
        self::assertSame(77, $result['items'][3]['id']);
        self::assertSame('Translated', $result['items'][3]['label']);
    }

    private function setUpNavigation(
        PageTreeChildrenFakeWpdb $database,
        bool $loggedIn,
        array $hiddenPostIds,
        array $pageForPostTypes,
    ): void {
        $this->setStaticPropertyValue(GetGlobal::class, 'cachedGlobals', ['wpdb' => $database]);
        CurrentPostId::$pageId = 99999;
        WpService::set(new FakeWpService(['isUserLoggedIn' => $loggedIn]));
        NavigationWpCache::setCache('hide_in_menu', $hiddenPostIds ?: [PHP_INT_MAX], false);
        NavigationWpCache::setCache('pageForPostType:v2', $pageForPostTypes, false);
    }

    private function getStaticPropertyValue(string $className, string $propertyName): mixed
    {
        return (new ReflectionProperty($className, $propertyName))->getValue();
    }

    private function setStaticPropertyValue(string $className, string $propertyName, mixed $value): void
    {
        (new ReflectionProperty($className, $propertyName))->setValue(null, $value);
    }

    private function menu(array $items): MenuInterface
    {
        return new class($items) implements MenuInterface {
            public function __construct(
                private array $items,
            ) {}

            public function getMenu(): array
            {
                return ['items' => $this->items];
            }

            public function getConfig(): MenuConfigInterface
            {
                return new MenuConfig('test');
            }
        };
    }
}

class PageTreeChildrenFakeWpdb
{
    public string $posts = 'posts';
    public string $postmeta = 'postmeta';
    public array $queries = [];
    private array $columnResults;

    public function __construct(array $columnResults)
    {
        $this->columnResults = $columnResults;
    }

    public function prepare(string $sql, mixed ...$arguments): string
    {
        $index = 0;
        return preg_replace_callback(
            '/%[ds]/',
            static function (array $match) use (&$index, $arguments): string {
                $value = $arguments[$index++];
                return $match[0] === '%d' ? (string) (int) $value : "'" . addslashes((string) $value) . "'";
            },
            $sql,
        );
    }

    public function get_col(string $sql): array
    {
        $this->queries[] = $sql;
        return array_shift($this->columnResults) ?? [];
    }

    public function get_results(string $sql, mixed $output = OBJECT): array
    {
        $this->queries[] = $sql;
        return [];
    }

    public function setColumnResults(array $columnResults): void
    {
        $this->columnResults = $columnResults;
    }
}
