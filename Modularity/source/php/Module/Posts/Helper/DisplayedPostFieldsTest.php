<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Closure;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class DisplayedPostFieldsTest extends TestCase
{
    #[TestDox('returns the title when the title is displayed')]
    public function testReturnsTitleWhenDisplayed()
    {
        static::assertSame('Title', $this->createFields(['title'])->getTitle($this->getPost()));
    }

    #[TestDox('returns false for the title when the title is not displayed')]
    public function testReturnsFalseForTitleWhenNotDisplayed()
    {
        static::assertFalse($this->createFields([])->getTitle($this->getPost()));
    }

    #[TestDox('returns the excerpt trimmed to the excerpt length when the excerpt is displayed')]
    public function testReturnsTrimmedExcerptWhenDisplayed()
    {
        $fields = $this->createFields(
            ['excerpt'],
            getExcerpt: static fn(PostObjectInterface $post, int $nbrOfWords) => "excerpt of {$post->getId()} in {$nbrOfWords} words"
        );

        static::assertSame('excerpt of 1 in 20 words', $fields->getExcerpt($this->getPost()));
    }

    #[TestDox('returns false for the excerpt when the excerpt is not displayed')]
    public function testReturnsFalseForExcerptWhenNotDisplayed()
    {
        static::assertFalse($this->createFields([])->getExcerpt($this->getPost()));
    }

    #[TestDox('returns the reading time when the reading time is displayed')]
    public function testReturnsReadingTimeWhenDisplayed()
    {
        $fields = $this->createFields(['reading_time'], getReadingTime: static fn() => '3 min');

        static::assertSame('3 min', $fields->getReadingTime($this->getPost()));
    }

    #[TestDox('returns false for the reading time when the reading time is not displayed')]
    public function testReturnsFalseForReadingTimeWhenNotDisplayed()
    {
        $fields = $this->createFields([], getReadingTime: static fn() => '3 min');

        static::assertFalse($fields->getReadingTime($this->getPost()));
    }

    #[TestDox('returns the comment count as a string when the comment count is displayed')]
    public function testReturnsCommentCountWhenDisplayed()
    {
        static::assertSame('4', $this->createFields(['comment_count'])->getCommentCount($this->getPost()));
    }

    #[TestDox('returns false for the comment count when the comment count is not displayed')]
    public function testReturnsFalseForCommentCountWhenNotDisplayed()
    {
        static::assertFalse($this->createFields([])->getCommentCount($this->getPost()));
    }

    /**
     * @param string[] $displayedFields
     */
    private function createFields(
        array $displayedFields,
        ?Closure $getExcerpt = null,
        ?Closure $getReadingTime = null
    ): DisplayedPostFields {
        return new DisplayedPostFields(
            $displayedFields,
            20,
            $getExcerpt ?? static fn() => '',
            $getReadingTime ?? static fn() => ''
        );
    }

    private function getPost(): PostObjectInterface
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getId')->willReturn(1);
        $post->method('getTitle')->willReturn('Title');
        $post->method('getCommentCount')->willReturn(4);

        return $post;
    }
}
