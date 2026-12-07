<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use Municipio\PostObject\PostObjectInterface;

/**
 * Groups posts by the name of their first term, for the archive PDF.
 */
class PostsGroupedByFirstTerm
{
    /**
     * Constructor.
     *
     * @param string[] $taxonomies  Taxonomies to look for the first term in, in order.
     * @param string   $otherLabel Group label for posts without a term.
     */
    public function __construct(
        private array $taxonomies,
        private string $otherLabel
    ) {
    }

    /**
     * Group the posts.
     *
     * @param PostObjectInterface[] $posts
     * @return array<string, PostObjectInterface[]> Groups sorted by term name, with posts without a term last.
     */
    public function group(array $posts): array
    {
        $groups            = [];
        $postsWithoutTerms = [];

        foreach ($posts as $post) {
            $termName = $this->getFirstTermName($post);

            if ($termName === null) {
                $postsWithoutTerms[] = $post;
                continue;
            }

            $groups[$termName][] = $post;
        }

        ksort($groups);

        if ($postsWithoutTerms !== []) {
            $groups[$this->otherLabel] = $postsWithoutTerms;
        }

        return $groups;
    }

    /**
     * Get the name of the first term of the post, looking through the taxonomies in order.
     */
    private function getFirstTermName(PostObjectInterface $post): ?string
    {
        foreach ($this->taxonomies as $taxonomy) {
            $term = array_values($post->getTerms([$taxonomy]))[0] ?? null;

            if ($term !== null && $term->name !== '') {
                return $term->name;
            }
        }

        return null;
    }
}
