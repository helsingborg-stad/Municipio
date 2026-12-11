<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AncestorResolverTest extends TestCase
{
    #[TestDox('resolve() walks up the page tree from the top level down to the post')]
    public function testWalksUpPageTree(): void
    {
        $resolver = $this->createResolver([
            3 => $this->post(3, 2),
            2 => $this->post(2, 1),
            1 => $this->post(1, 0),
        ]);

        $this->assertSame([0, 3, 2, 1], $resolver->resolve(3));
    }

    #[TestDox('resolve() continues through the page mapped to a top level post\'s post type')]
    public function testContinuesThroughPageForPostType(): void
    {
        $resolver = $this->createResolver(
            [
                20 => $this->post(20, 0, 'school'),
                10 => $this->post(10, 5),
                5  => $this->post(5, 0),
            ],
            [10 => 'school']
        );

        $this->assertSame([0, 20, 10, 5], $resolver->resolve(20));
    }

    #[TestDox('resolve() does not follow the parent of an unpublished post')]
    public function testDoesNotFollowParentOfUnpublishedPost(): void
    {
        $resolver = $this->createResolver([
            3 => $this->post(3, 2, 'page', 'draft'),
            2 => $this->post(2, 0),
        ]);

        $this->assertSame([0, 3], $resolver->resolve(3));
    }

    #[TestDox('resolve() stops when the tree loops')]
    public function testStopsOnLoop(): void
    {
        $resolver = $this->createResolver([
            2 => $this->post(2, 1),
            1 => $this->post(1, 2),
        ]);

        $this->assertSame([0, 2, 1], $resolver->resolve(2));
    }

    private function createResolver(array $posts, array $pageForPostTypeIds = []): AncestorResolver
    {
        return new AncestorResolver(
            new FakeWpService(['getPost' => fn ($id) => $posts[$id] ?? null]),
            new class ($pageForPostTypeIds) implements PageForPostTypeIdsInterface {
                public function __construct(private array $ids)
                {
                }

                public function get(): array
                {
                    return $this->ids;
                }
            }
        );
    }

    private function post(int $id, int $parent, string $postType = 'page', string $status = 'publish'): \WP_Post
    {
        $post              = new \WP_Post((object) []);
        $post->ID          = $id;
        $post->post_parent = $parent;
        $post->post_type   = $postType;
        $post->post_status = $status;

        return $post;
    }
}
