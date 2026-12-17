<?php

namespace Municipio\PostsList;

use Municipio\PostsList\Config\AppearanceConfig\DefaultAppearanceConfig;
use Municipio\PostsList\Config\FilterConfig\DefaultFilterConfig;
use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\PostsList\GetPosts\WpQueryFactoryInterface;
use Municipio\PostsList\QueryVars\QueryVars;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostsListTest extends TestCase
{
    #[TestDox('getData returns an array')]
    public function testGetDataReturnsArray(): void
    {
        $getPostsConfig = new DefaultGetPostsConfig();
        $appearanceConfig = new DefaultAppearanceConfig();
        $filterConfig = new DefaultFilterConfig();
        $wpQueryFactory = $this->getWpQueryFactory();
        $wpService = new FakeWpService(['getPosts' => [], 'addFilter' => true]);
        $queryVars = new QueryVars('posts_list_');
        $wpdb = $this->getWpDb();
        $postsList = new PostsList(
            $getPostsConfig,
            $appearanceConfig,
            $filterConfig,
            $wpQueryFactory,
            $queryVars,
            $wpService,
            $wpdb,
        );

        $this->assertIsArray($postsList->getData());
    }

    #[TestDox('hasTaxonomyFilters is true only when taxonomies are enabled for filtering')]
    public function testHasTaxonomyFilters(): void
    {
        $this->assertFalse($this->createPostsList(new DefaultFilterConfig())->getData()['hasTaxonomyFilters']);

        $filterConfig = new class extends DefaultFilterConfig {
            public function getTaxonomiesEnabledForFiltering(): array
            {
                return [new \stdClass()];
            }
        };

        $this->assertTrue($this->createPostsList($filterConfig)->getData()['hasTaxonomyFilters']);
    }

    private function createPostsList(DefaultFilterConfig $filterConfig): PostsList
    {
        return new PostsList(
            new DefaultGetPostsConfig(),
            new DefaultAppearanceConfig(),
            $filterConfig,
            $this->getWpQueryFactory(),
            new QueryVars('posts_list_'),
            new FakeWpService(['getPosts' => [], 'addFilter' => true]),
            $this->getWpDb(),
        );
    }

    private function getWpQueryFactory(): WpQueryFactoryInterface
    {
        return new class implements \Municipio\PostsList\GetPosts\WpQueryFactoryInterface {
            public static function create($query = ''): \WP_Query
            {
                $wpQuery = new class extends \WP_Query {
                    public function get_posts() // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
                    {
                        throw new \LogicException('WP_Query has already been executed by its constructor.');
                    }
                };

                $wpQuery->posts = [];
                $wpQuery->max_num_pages = 0;

                return $wpQuery;
            }
        };
    }

    private function getWpDb(): \wpdb
    {
        return new class('', '', '', '') extends \wpdb {};
    }
}
