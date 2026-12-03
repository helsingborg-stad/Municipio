<?php

declare(strict_types=1);

namespace Municipio\PostsList;

use Municipio\PostsList\ConfigMapper\PostsListConfigDTOInterface;
use Municipio\PostsList\Config\AppearanceConfig\DefaultAppearanceConfig;
use Municipio\PostsList\Config\FilterConfig\DefaultFilterConfig;
use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\SchemaData\Utils\SchemaToPostTypesResolver\SchemaToPostTypeResolverInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostsListFactoryTest extends TestCase
{
    #[TestDox('creates PostsList instance')]
    public function testCreatePostsListInstance(): void
    {
        $wpService = new FakeWpService(['addFilter' => true]);
        $wpdb = new class('', '', '', '') extends \wpdb {};
        $schemaResolver = new class implements SchemaToPostTypeResolverInterface {
            public function resolve(string $schemaType): array
            {
                return [];
            }
        };
        $factory = new PostsListFactory($wpService, $wpdb, $schemaResolver);
        $postsList = $factory->create($this->createMock(PostsListConfigDTOInterface::class));

        static::assertInstanceOf(PostsList::class, $postsList);
    }

    #[DataProvider('eventExpirationCases')]
    #[TestDox('event expiration applies only to opted-in single-event lists')]
    public function testEventExpirationIsScopedToEventArchives(array $postTypes, bool $enabled, bool $expected): void
    {
        // Arrange
        $getPostsConfig = new class ($postTypes) extends DefaultGetPostsConfig {
            public function __construct(private array $postTypes) {}

            public function getPostTypes(): array
            {
                return $this->postTypes;
            }
        };
        $dto = $this->createMock(PostsListConfigDTOInterface::class);
        $dto->method('getGetPostsConfig')->willReturn($getPostsConfig);
        $dto->method('getFilterConfig')->willReturn(new DefaultFilterConfig());
        $dto->method('getAppearanceConfig')->willReturn(new DefaultAppearanceConfig());
        $dto->method('getQueryVarsPrefix')->willReturn('archive_');
        $resolver = new class implements SchemaToPostTypeResolverInterface {
            public function resolve(string $schemaType): array
            {
                return $schemaType === 'Event' ? ['event'] : [];
            }
        };
        $factory = new PostsListFactory(new FakeWpService(['addFilter' => true]), new class ('', '', '', '') extends \wpdb {}, $resolver, $enabled);

        // Act
        $list = $factory->create($dto);
        $cutoff = (new \ReflectionProperty(PostsList::class, 'eventExpiration'))->getValue($list);

        // Assert
        static::assertSame($expected, is_string($cutoff));
    }

    /** @return array<string, array{array<string>, bool, bool}> */
    public static function eventExpirationCases(): array
    {
        return [
            'event archive' => [['event'], true, true],
            'ordinary event list' => [['event'], false, false],
            'non-event archive' => [['post'], true, false],
            'mixed post types' => [['event', 'post'], true, false],
        ];
    }
}
