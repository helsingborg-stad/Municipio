<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use AcfService\Implementations\FakeAcfService;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WP_Post;
use ComponentLibrary\Integrations\Image\ImageInterface;

class PdfPostObjectFactoryTest extends TestCase
{
    #[TestDox('creates the post object from the WP_Post')]
    public function testCreatesPostObjectFromWpPost()
    {
        $wpPost     = $this->getWpPost(id: 3);
        $postObject = $this->getPostObject(id: 3);
        $passedPost = null;

        $result = $this->createFactory(
            convert: static function (WP_Post $post) use ($postObject, &$passedPost) {
                $passedPost = $post;
                return $postObject;
            }
        )->create($wpPost);

        static::assertSame($wpPost, $passedPost);
        static::assertSame(3, $result->getId());
    }

    #[TestDox('keeps the featured image when the post shows it')]
    public function testKeepsFeaturedImageWhenShown()
    {
        $image = $this->createStub(ImageInterface::class);

        $result = $this->createFactory(showFeaturedImage: true, image: $image)->create($this->getWpPost());

        static::assertSame($image, $result->getImage());
    }

    #[TestDox('hides the featured image when the post does not show it')]
    public function testHidesFeaturedImageWhenNotShown()
    {
        $image = $this->createStub(ImageInterface::class);

        $result = $this->createFactory(showFeaturedImage: false, image: $image)->create($this->getWpPost());

        static::assertNull($result->getImage());
    }

    #[TestDox('reads the show featured image setting of the post')]
    public function testReadsShowFeaturedImageSettingOfThePost()
    {
        $acfService = new FakeAcfService(['getField' => static fn() => true]);
        $factory    = new PdfPostObjectFactory($acfService, fn() => $this->getPostObject(id: 9));

        $factory->create($this->getWpPost(id: 9));

        static::assertSame(['post_single_show_featured_image', 9], array_slice($acfService->methodCalls['getField'][0], 0, 2));
    }

    private function createFactory(
        bool $showFeaturedImage = true,
        ?ImageInterface $image = null,
        ?\Closure $convert = null
    ): PdfPostObjectFactory {
        return new PdfPostObjectFactory(
            new FakeAcfService(['getField' => static fn() => $showFeaturedImage]),
            $convert ?? fn() => $this->getPostObject(image: $image)
        );
    }

    private function getWpPost(int $id = 1): WP_Post
    {
        $post     = new WP_Post((object) []);
        $post->ID = $id;

        return $post;
    }

    private function getPostObject(int $id = 1, ?ImageInterface $image = null): PostObjectInterface
    {
        $postObject = $this->createStub(PostObjectInterface::class);
        $postObject->method('getId')->willReturn($id);
        $postObject->method('getImage')->willReturn($image);

        return $postObject;
    }
}
