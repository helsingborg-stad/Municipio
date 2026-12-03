<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WP_Term;

class PostsGroupedByFirstTermTest extends TestCase
{
    #[TestDox('groups posts by the name of their first term, sorted by name')]
    public function testGroupsPostsByFirstTermSortedByName()
    {
        $news   = $this->getPost(['category' => ['News']]);
        $events = $this->getPost(['category' => ['Events']]);
        $more   = $this->getPost(['category' => ['News', 'Events']]);

        $groups = (new PostsGroupedByFirstTerm(['category'], 'Other'))->group([$news, $events, $more]);

        static::assertSame(['Events' => [$events], 'News' => [$news, $more]], $groups);
    }

    #[TestDox('takes the first term from the taxonomies in the given order')]
    public function testTakesFirstTermFromTaxonomiesInGivenOrder()
    {
        $post = $this->getPost(['category' => ['Zebra'], 'post_tag' => ['Apple']]);

        $groups = (new PostsGroupedByFirstTerm(['category', 'post_tag'], 'Other'))->group([$post]);

        static::assertSame(['Zebra' => [$post]], $groups);
    }

    #[TestDox('puts posts without terms last, under the other label')]
    public function testPutsPostsWithoutTermsLastUnderOtherLabel()
    {
        $withoutTerm = $this->getPost([]);
        $withTerm    = $this->getPost(['category' => ['Zebra']]);

        $groups = (new PostsGroupedByFirstTerm(['category'], 'Other'))->group([$withoutTerm, $withTerm]);

        static::assertSame(['Zebra' => [$withTerm], 'Other' => [$withoutTerm]], $groups);
    }

    #[TestDox('puts all posts under the other label when there are no taxonomies')]
    public function testPutsAllPostsUnderOtherLabelWithoutTaxonomies()
    {
        $post = $this->getPost(['category' => ['News']]);

        $groups = (new PostsGroupedByFirstTerm([], 'Other'))->group([$post]);

        static::assertSame(['Other' => [$post]], $groups);
    }

    #[TestDox('returns no groups when there are no posts')]
    public function testReturnsNoGroupsWithoutPosts()
    {
        static::assertSame([], (new PostsGroupedByFirstTerm(['category'], 'Other'))->group([]));
    }

    /**
     * @param array<string, string[]> $termNamesByTaxonomy
     */
    private function getPost(array $termNamesByTaxonomy): PostObjectInterface
    {
        $post = $this->createStub(PostObjectInterface::class);
        $post->method('getTerms')->willReturnCallback(
            fn(array $taxonomies) => array_map(
                $this->getTerm(...),
                $termNamesByTaxonomy[$taxonomies[0]] ?? []
            )
        );

        return $post;
    }

    private function getTerm(string $name): WP_Term
    {
        $term       = new WP_Term((object) []);
        $term->name = $name;

        return $term;
    }
}
