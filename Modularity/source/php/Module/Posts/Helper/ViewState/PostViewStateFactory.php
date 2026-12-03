<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

use Modularity\Module\Posts\Helper\DomainChecker;
use Municipio\PostObject\PostObjectInterface;

/**
 * Creates the view states of the posts in a posts module from its settings.
 */
class PostViewStateFactory
{
    private const STICKY_COLUMNS_CLASS = 'o-grid-12@md';

    /**
     * Constructor.
     *
     * @param bool        $displayImage              Whether the module shows post images.
     * @param string      $columnsClass              Columns class of a post.
     * @param string|null $highlightedColumnsClass   Columns class of the highlighted first post, or null when the first post is not highlighted.
     * @param bool        $openExternalLinksInNewTab Whether links to other domains open in a new tab.
     */
    public function __construct(
        private bool $displayImage,
        private string $columnsClass,
        private ?string $highlightedColumnsClass,
        private bool $openExternalLinksInNewTab,
        private DomainChecker $domainChecker,
    ) {}

    /**
     * Create the view state of a post.
     *
     * @param int $index Position of the post among the posts of the module, starting at 0.
     */
    public function create(PostObjectInterface $post, int $index): PostViewState
    {
        $isHighlighted = $index === 0 && $this->highlightedColumnsClass !== null;

        return new PostViewState(
            [$isHighlighted ? $this->highlightedColumnsClass : $this->columnsClass],
            $this->getAttributeList($post),
            $isHighlighted,
            $this->hasPlaceholderImage($post),
        );
    }

    /**
     * Create the view state of a sticky post, which is highlighted at full width.
     */
    public function createSticky(PostObjectInterface $post): PostViewState
    {
        return new PostViewState(
            [self::STICKY_COLUMNS_CLASS],
            $this->getAttributeList($post),
            true,
            $this->hasPlaceholderImage($post),
        );
    }

    /**
     * Whether a placeholder is shown in place of the missing image of a post.
     */
    private function hasPlaceholderImage(PostObjectInterface $post): bool
    {
        return $this->displayImage && $post->getImage() === null;
    }

    /**
     * Get the wrapper attributes of a post.
     *
     * @return array<string, string|int>
     */
    private function getAttributeList(PostObjectInterface $post): array
    {
        $attributeList = ['data-js-item-id' => $post->getId()];

        if ($this->openExternalLinksInNewTab && !$this->domainChecker->isSameDomain($post->getPermalink())) {
            $attributeList['target'] = '_blank';
        }

        return $attributeList;
    }
}
