<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper\ViewState;

/**
 * How the posts module shows a post: its wrapper classes and attributes, and whether it is highlighted.
 */
final class PostViewState
{
    /**
     * Constructor.
     *
     * @param string[] $classList
     * @param array<string, string|int> $attributeList
     */
    public function __construct(
        public readonly array $classList = [],
        public readonly array $attributeList = [],
        public readonly bool $isHighlighted = false,
        public readonly bool $hasPlaceholderImage = false,
    ) {}

    /**
     * Get a copy with a class added last.
     */
    public function withClass(string $class): self
    {
        return new self([...$this->classList, $class], $this->attributeList, $this->isHighlighted, $this->hasPlaceholderImage);
    }
}
