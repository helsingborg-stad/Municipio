<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Closure;
use Municipio\PostObject\PostObjectInterface;

/**
 * Resolves the post fields that the posts module is set to display.
 *
 * A field that is not displayed resolves to false.
 */
class DisplayedPostFields
{
    /**
     * Constructor.
     *
     * @param string[] $displayedFields  The displayed fields, as in the posts_fields setting.
     * @param int      $excerptLength    Number of words to trim the excerpt to.
     * @param Closure  $getExcerpt       fn(PostObjectInterface $post, int $nbrOfWords): string
     * @param Closure  $getReadingTime   fn(PostObjectInterface $post): int|string|null
     */
    public function __construct(
        private array $displayedFields,
        private int $excerptLength,
        private Closure $getExcerpt,
        private Closure $getReadingTime,
    ) {}

    /**
     * Get the title of the post.
     */
    public function getTitle(PostObjectInterface $post): string|false
    {
        return $this->isDisplayed('title') ? $post->getTitle() : false;
    }

    /**
     * Get the excerpt of the post, trimmed to the excerpt length.
     */
    public function getExcerpt(PostObjectInterface $post): string|false
    {
        return $this->isDisplayed('excerpt') ? ($this->getExcerpt)($post, $this->excerptLength) : false;
    }

    /**
     * Get the reading time of the post.
     */
    public function getReadingTime(PostObjectInterface $post): int|string|false
    {
        return $this->isDisplayed('reading_time') ? ($this->getReadingTime)($post) ?? false : false;
    }

    /**
     * Get the comment count of the post.
     */
    public function getCommentCount(PostObjectInterface $post): string|false
    {
        return $this->isDisplayed('comment_count') ? (string) $post->getCommentCount() : false;
    }

    /**
     * Whether a field is displayed.
     */
    private function isDisplayed(string $field): bool
    {
        return in_array($field, $this->displayedFields, true);
    }
}
