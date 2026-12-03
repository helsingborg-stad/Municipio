<?php

namespace Municipio\PostsList\Config\GetPostsConfig;

use Municipio\PostsList\Config\AppearanceConfig\DefaultAppearanceConfig;
use Municipio\PostsList\Config\FilterConfig\DefaultFilterConfig;
use Municipio\PostsList\GetPosts\MapPostArgsFromPostsListConfig;
use PHPUnit\Framework\Attributes\TestDox;

class MapPostArgsFromPostsListConfigTest extends \PHPUnit\Framework\TestCase
{
    #[TestDox('returns array')]
    public function testGetPostsReturnsArray(): void
    {
        $getPosts = new MapPostArgsFromPostsListConfig(new DefaultGetPostsConfig(), new DefaultFilterConfig(), new DefaultAppearanceConfig());

        $this->assertIsArray($getPosts->getPostsArgs());
    }

    #[TestDox('applies the event expiration cutoff to a list without a date field')]
    public function testAppliesEventExpirationWithoutDateField(): void
    {
        // Arrange
        $config = new class extends DefaultGetPostsConfig {
            public function getDateSource(): string
            {
                return 'none';
            }
        };
        $mapper = new MapPostArgsFromPostsListConfig($config, new DefaultFilterConfig(), new DefaultAppearanceConfig(), '2026-12-02 12:00:00');

        // Act
        $args = $mapper->getPostsArgs();

        // Assert
        static::assertSame([
            'key' => 'startDate',
            'value' => '2026-12-02 12:00:00',
            'compare' => '>=',
            'type' => 'DATETIME',
        ], $args['meta_query']['municipio_event_not_expired']);
    }

    #[TestDox('does not add an event expiration constraint without a cutoff')]
    public function testDoesNotApplyEventExpirationWithoutCutoff(): void
    {
        // Arrange
        $mapper = new MapPostArgsFromPostsListConfig(new DefaultGetPostsConfig(), new DefaultFilterConfig(), new DefaultAppearanceConfig());

        // Act
        $args = $mapper->getPostsArgs();

        // Assert
        static::assertArrayNotHasKey('municipio_event_not_expired', $args['meta_query'] ?? []);
    }
}
