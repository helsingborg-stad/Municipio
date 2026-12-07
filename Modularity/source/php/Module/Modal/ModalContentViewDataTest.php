<?php

declare(strict_types=1);

namespace Modularity\Module\Modal;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class ModalContentViewDataTest extends TestCase
{
    #[TestDox('reads the modal id, title and content from the modal content post')]
    public function testReadsIdTitleAndContentFromPost(): void
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getId')->willReturn(12);
        $post->method('getTitle')->willReturn('Opening hours');
        $post->method('getContent')->willReturn('<p>Open every day</p>');

        static::assertSame(
            ['modalId' => 12, 'modalContentTitle' => 'Opening hours', 'modalContent' => '<p>Open every day</p>'],
            (new ModalContentViewData())->create($post),
        );
    }

    #[TestDox('has no modal id, title or content when no modal content post is selected')]
    public function testHasNoContentWithoutPost(): void
    {
        static::assertSame(
            ['modalId' => 0, 'modalContentTitle' => false, 'modalContent' => false],
            (new ModalContentViewData())->create(null),
        );
    }
}
