<?php

declare(strict_types=1);

namespace Municipio\PostObject\Factory;

use AcfService\Implementations\FakeAcfService;
use Municipio\PostObject\Decorators\AbstractPostObjectDecorator;
use Municipio\PostObject\PostObjectInterface;
use Municipio\SchemaData\SchemaObjectFromPost\SchemaObjectFromPostInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class CreatePostObjectFromWpPostArchiveDateTest extends TestCase
{
    private const POST_DATE = '2020-01-01 09:00:00';

    #[TestDox('create() returns a post object whose archive date is the published time of decorators added through the decorate filter')]
    public function testArchiveDateUsesPublishedTimeOfCustomDecorators(): void
    {
        $decoratedTime = 1_801_130_400;
        $factory       = $this->createFactory(
            fn(string $hook, mixed $value) => $hook === CreatePostObjectFromWpPost::DECORATE_FILTER_NAME
                ? $this->decorateWithPublishedTime($value, $decoratedTime)
                : $value
        );

        $postObject = $factory->create($this->getWpPost(id: 4711));

        static::assertSame($decoratedTime, $postObject->getArchiveDateTimestamp());
    }

    #[TestDox('create() returns a post object whose archive date is the published time from the getPublishedTime filter')]
    public function testArchiveDateUsesFilteredPublishedTime(): void
    {
        $filteredTime = 1_801_216_800;
        $factory      = $this->createFactory(
            static fn(string $hook, mixed $value) => $hook === 'Municipio/PostObject/getPublishedTime' ? $filteredTime : $value
        );

        $postObject = $factory->create($this->getWpPost(id: 4712));

        static::assertSame($filteredTime, $postObject->getArchiveDateTimestamp());
    }

    /**
     * Create a factory whose posts get their archive date from the published time.
     *
     * @param callable(string, mixed): mixed $applyFilters
     */
    private function createFactory(callable $applyFilters): CreatePostObjectFromWpPost
    {
        return new CreatePostObjectFromWpPost(
            new FakeWpService([
                'applyFilters'     => $applyFilters,
                'getThemeMod'      => static fn(string $name, mixed $default = false) => $default,
                'getCurrentBlogId' => static fn() => 1,
            ]),
            new FakeAcfService(),
            $this->createStub(SchemaObjectFromPostInterface::class)
        );
    }

    private function decorateWithPublishedTime(PostObjectInterface $postObject, int $publishedTime): PostObjectInterface
    {
        return new class ($postObject, $publishedTime) extends AbstractPostObjectDecorator {
            public function __construct(PostObjectInterface $postObject, private int $publishedTime)
            {
                parent::__construct($postObject);
            }

            public function getPublishedTime(bool $gmt = false): int
            {
                return $this->publishedTime;
            }
        };
    }

    private function getWpPost(int $id): \WP_Post
    {
        $post            = new \WP_Post([]);
        $post->ID        = $id;
        $post->post_type = 'post';
        $post->post_date = self::POST_DATE;

        return $post;
    }
}
