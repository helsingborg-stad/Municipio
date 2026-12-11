<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class BreadcrumbItemsTest extends TestCase
{
    #[TestDox('get() returns null without a current post outside post type archives')]
    public function testReturnsNullWithoutPost(): void
    {
        $this->assertNull($this->createSut(['getPost' => null])->get(1));
    }

    #[TestDox('get() returns home followed by the page tree ancestors on a page')]
    public function testHomeAndAncestorsOnPage(): void
    {
        $items = $this->createSut([], [0, 3, 2])->get(3);

        $this->assertSame(['home', 3, 2], array_keys($items));
        $this->assertSame('home', $items['home']['icon']);
        $this->assertSame('Title 2', $items[2]['label']);
    }

    #[TestDox('get() puts the archive item last and leaves out the mapped page on a mapped post type archive')]
    public function testMappedPostTypeArchive(): void
    {
        $postType        = new \WP_Post_Type('school');
        $postType->name  = 'school';
        $postType->label = 'Schools';

        $items = $this->createSut([
            'getPost'                => null,
            'isPostTypeArchive'      => true,
            'isArchive'              => true,
            'getQueriedObject'       => $postType,
            'getPostTypeArchiveLink' => fn ($type) => $type === 'school' ? 'https://example.test/schools/' : false,
        ], [0, 10, 5])->get(10);

        $this->assertSame(['home', 5, 6], array_keys($items));
        $this->assertSame('https://example.test/schools/', $items[6]['href']);
        $this->assertSame('Title 10', $items[6]['label']);
    }

    #[TestDox('get() puts the archive item before the ancestors on a single post')]
    public function testSinglePostWithArchive(): void
    {
        $post            = new \WP_Post((object) []);
        $post->post_type = 'news';
        $postTypeObject        = new \WP_Post_Type('news');
        $postTypeObject->label = 'News';

        $items = $this->createSut([
            'getQueriedObject'       => $post,
            'getPostTypeArchiveLink' => 'https://example.test/news/',
            'getPostTypeObject'      => $postTypeObject,
        ], [0, 7])->get(7);

        $this->assertSame(['home', 0, 7], array_keys($items));
        $this->assertSame('News', $items[0]['label']);
    }

    #[TestDox('get() passes the context to the breadcrumb items filter')]
    public function testPassesContextToFilter(): void
    {
        $wpService = $this->wpService([]);

        $this->createSut([], [0, 1], $wpService)->get(1);

        $call = $wpService->methodCalls['applyFilters'][0];
        $this->assertSame('Municipio/Breadcrumbs/Items', $call[0]);
        $this->assertSame('modularity', $call[3]);
    }

    private function createSut(array $returnValues, array $ancestors = [0], ?FakeWpService $wpService = null): BreadcrumbItems
    {
        $wpService ??= $this->wpService($returnValues);
        $noMappings  = new class implements PageForPostTypeIdsInterface {
            public function get(): array
            {
                return [];
            }
        };
        $ancestorResolver = new class ($ancestors) implements AncestorResolverInterface {
            public function __construct(private array $ancestors)
            {
            }

            public function resolve(int $postId): array
            {
                return $this->ancestors;
            }
        };

        return new BreadcrumbItems(
            $wpService,
            new HomeItem($wpService),
            new ArchiveItem($wpService, new ArchiveLabelResolver($wpService)),
            new AncestorItems($wpService, $ancestorResolver, $noMappings)
        );
    }

    private function wpService(array $returnValues): FakeWpService
    {
        return new FakeWpService(array_merge([
            'getPost'                => new \WP_Post((object) []),
            'getQueriedObject'       => null,
            'isFrontPage'            => false,
            'isArchive'              => false,
            'isPostTypeArchive'      => false,
            'getOption'              => 'home',
            'getHomeUrl'             => 'https://example.test/',
            '__'                     => fn ($text) => $text,
            'getPostTypeArchiveLink' => false,
            'getTheTitle'            => fn ($id) => 'Title ' . $id,
            'getPostStatus'          => 'publish',
            'getPermalink'           => fn ($id) => 'https://example.test/' . $id . '/',
            'applyFilters'           => fn ($hook, $value) => $value,
        ], $returnValues));
    }
}
