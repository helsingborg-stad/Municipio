<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class GetTagsPerSiteTest extends TestCase
{
    #[TestDox('gets the tags of a post from a tags callable created for the posts of its site')]
    public function testGetsTagsFromCallableCreatedForPostsOfItsSite()
    {
        $first      = $this->getPost(id: 1, blogId: 1);
        $other      = $this->getPost(id: 2, blogId: 2);
        $second     = $this->getPost(id: 3, blogId: 1);
        $createdFor = [];

        $getTags = new GetTagsPerSite(
            [$first, $other, $second],
            static function (array $sitePosts) use (&$createdFor) {
                $createdFor[] = array_map(static fn(PostObjectInterface $post) => $post->getId(), $sitePosts);
                return static fn(PostObjectInterface $post) => [['label' => "tag of {$post->getId()}"]];
            }
        );

        static::assertSame([['label' => 'tag of 3']], $getTags($second));
        static::assertSame([[1, 3]], $createdFor);
    }

    #[TestDox('creates the tags callable of a site only once')]
    public function testCreatesTagsCallableOfSiteOnlyOnce()
    {
        $first   = $this->getPost(id: 1, blogId: 1);
        $second  = $this->getPost(id: 2, blogId: 1);
        $created = 0;

        $getTags = new GetTagsPerSite(
            [$first, $second],
            static function () use (&$created) {
                $created++;
                return static fn() => [];
            }
        );

        $getTags($first);
        $getTags($second);

        static::assertSame(1, $created);
    }

    private function getPost(int $id, int $blogId): PostObjectInterface
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getId')->willReturn($id);
        $post->method('getBlogId')->willReturn($blogId);

        return $post;
    }
}
