<?php

declare(strict_types=1);

namespace Municipio\PostsList\Block\PostsListBlockRenderer\ConfigMappers;

use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\PostsList\Config\GetPostsConfig\GetPostsConfigInterface;
use Municipio\PostsList\Config\GetPostsConfig\OrderDirection;
use WpService\Contracts\GetTerms;

class BlockAttributesToGetPostsConfigMapper
{
    public function __construct(
        private GetTerms $wpService,
    ) {}

    public function map(array $attributes): GetPostsConfigInterface
    {
        $terms = array_map(fn(array $term) => $this->wpService->getTerms([
            'taxonomy' => $term['taxonomy'],
            'include' => $term['terms'] ?? [],
        ]), $attributes['terms'] ?? []);

        // Ignore failed term queries before flattening the results.
        $terms = array_filter($terms, static fn($result): bool => is_array($result));
        $terms = array_reduce($terms, static fn(array $carry, array $result): array => array_merge($carry, $result), []);
        $terms = array_filter($terms, static fn($item) => is_a($item, \WP_Term::class));
        $order = $attributes['order'] === 'desc' ? OrderDirection::DESC : OrderDirection::ASC;
        $postsPerPage = (int) ($attributes['postsPerPage'] ?? 12);

        return new class($attributes, $terms, $attributes['orderBy'], $order, $postsPerPage) extends DefaultGetPostsConfig {
            public function __construct(
                private array $attributes,
                private array $terms,
                private ?string $orderBy,
                private OrderDirection $order,
                private int $postsPerPage,
            ) {}

            public function getPostTypes(): array
            {
                return [$this->attributes['postType'] ?? 'post'];
            }

            public function getIncludedPostIds(): array
            {
                return $this->attributes['includedPostIds'] ?? [];
            }

            public function paginationEnabled(): bool
            {
                return $this->attributes['paginationEnabled'] ?? true;
            }

            public function archiveLinkEnabled(): bool
            {
                return (bool) ($this->attributes['archiveLinkEnabled'] ?? false);
            }

            public function isFacettingTaxonomyQueryEnabled(): bool
            {
                return ($this->attributes['taxonomyQueryRelation'] ?? 'OR') === 'AND';
            }

            public function getPostsPerPage(): int
            {
                return $this->postsPerPage;
            }

            public function getTerms(): array
            {
                return $this->terms;
            }

            public function getOrder(): OrderDirection
            {
                return $this->order;
            }

            public function getOrderBy(): string
            {
                return $this->orderBy ?? 'date';
            }

            public function getDateSource(): string
            {
                return $this->attributes['dateSource'] ?? 'post_date';
            }

            public function getDateFrom(): ?string
            {
                return isset($this->attributes['dateFrom']) && $this->attributes['dateFrom'] !== '' ? $this->attributes['dateFrom'] : null;
            }

            public function getDateTo(): ?string
            {
                return isset($this->attributes['dateTo']) && $this->attributes['dateTo'] !== '' ? $this->attributes['dateTo'] : null;
            }
        };
    }
}
