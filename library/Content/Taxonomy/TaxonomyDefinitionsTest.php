<?php

declare(strict_types=1);

namespace Municipio\Content\Taxonomy;

use Municipio\TestUtils\InMemoryTaxonomies;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class TaxonomyDefinitionsTest extends TestCase
{
    private const ROWS = [
        ['label' => 'Tagg', 'slug' => 'tagg', 'public' => false, 'connected_post_types' => ['news', 'page']],
        ['label' => 'Area', 'slug' => 'area', 'public' => true, 'connected_post_types' => ['news']],
        ['label' => 'Unused', 'slug' => '', 'public' => true, 'connected_post_types' => false],
    ];

    #[TestDox('taxonomies are read by key, and the last one with the same key is used')]
    public function testGetAll(): void
    {
        $taxonomies = InMemoryTaxonomies::create([...self::ROWS, ['label' => 'tagg', 'slug' => 'last'], ['label' => '']])->definitions->getAll();

        $this->assertSame(['tagg', 'area', 'unused'], array_keys($taxonomies));
        $this->assertSame('last', $taxonomies['tagg']['slug']);
        $this->assertSame([], $taxonomies['unused']['connected_post_types']);
    }

    #[TestDox('the taxonomies a post type uses, and does not use, are separated')]
    public function testConnected(): void
    {
        $definitions = InMemoryTaxonomies::create(self::ROWS)->definitions;

        $this->assertSame(['tagg'], array_keys($definitions->getConnected('page')));
        $this->assertSame(['area', 'unused'], array_keys($definitions->getUnconnected('page')));
    }

    #[TestDox('changing a shared taxonomy keeps its slug and other post types')]
    public function testChangeShared(): void
    {
        $list = InMemoryTaxonomies::create(self::ROWS);

        $list->definitions->saveConnected('page', [['taxonomy_slug' => 'tagg', 'label' => ' Tags ', 'slug' => 'new', 'public' => '1', 'connected_post_types' => ['x']]]);

        $this->assertEquals(['taxonomy_slug' => 'tagg', 'label' => 'Tags', 'slug' => 'new', 'public' => '1', 'connected_post_types' => ['news', 'page']], $list->rows[0]);
        $this->assertSame('Tags', $list->definitions->getAll()['tagg']['label'], 'The key stays the same with a new display name.');
        $this->assertCount(3, $list->rows);
    }

    #[TestDox('a new taxonomy is connected to the post type')]
    public function testAdd(): void
    {
        $list = InMemoryTaxonomies::create([]);

        $list->definitions->saveConnected('page', [['taxonomy_slug' => 'My New', 'label' => '', 'slug' => 'new'], ['label' => 'No slug']]);

        $this->assertEquals([['taxonomy_slug' => 'my-new', 'label' => '', 'connected_post_types' => ['page'], 'slug' => 'new']], $list->rows);
        $this->assertSame('my-new', TaxonomyDefinitions::getDisplayName($list->rows[0]));
    }

    #[TestDox('a removed taxonomy is disconnected if other post types use it, and deleted otherwise')]
    public function testRemove(): void
    {
        $list = InMemoryTaxonomies::create(self::ROWS);

        $list->definitions->saveConnected('news', []);

        $this->assertSame(['Tagg', 'Unused'], array_column($list->rows, 'label'));
        $this->assertSame(['page'], $list->rows[0]['connected_post_types']);
    }

    #[TestDox('existing taxonomies are connected, and unknown ones ignored')]
    public function testConnect(): void
    {
        $list = InMemoryTaxonomies::create(self::ROWS);

        $list->definitions->connect('page', ['unused', 'area', 'unknown']);

        $this->assertSame([['news', 'page'], ['news', 'page'], ['page']], array_column($list->rows, 'connected_post_types'));
    }

    #[TestDox('the key is made from the label until a slug is stored')]
    public function testKey(): void
    {
        $list = InMemoryTaxonomies::create([
            ['label' => 'Old one'],
            ['label' => 'Renamed', 'taxonomy_slug' => 'original'],
        ]);

        $this->assertSame(['old-one', 'original'], array_keys($list->definitions->getAll()));
        $this->assertSame('Old one', TaxonomyDefinitions::getDisplayName($list->definitions->getAll()['old-one']));
    }

    #[TestDox('a page opened before a shared taxonomy was changed elsewhere does not undo the change')]
    public function testStalePageKeepsNewerChanges(): void
    {
        $list   = InMemoryTaxonomies::create(self::ROWS);
        $loaded = [['taxonomy_slug' => 'tagg', 'label' => 'Tagg', 'slug' => 'tagg', 'public' => false]];

        $list->definitions->saveConnected('news', [
            ['taxonomy_slug' => 'tagg', 'label' => 'Tagg', 'slug' => 'newer', 'public' => '1'],
            ['taxonomy_slug' => 'area'],
        ]);
        $list->definitions->saveConnected('page', [['taxonomy_slug' => 'tagg', 'label' => 'Tags', 'slug' => 'tagg', 'public' => '0']], $loaded);

        $tagg = $list->definitions->getAll()['tagg'];
        $this->assertSame(['newer', '1', 'Tags'], [$tagg['slug'], $tagg['public'], $tagg['label']]);
    }

    #[TestDox('a page opened before a taxonomy was added or removed elsewhere does not undo it')]
    public function testStalePageKeepsNewerConnections(): void
    {
        $list   = InMemoryTaxonomies::create(self::ROWS);
        $loaded = [['taxonomy_slug' => 'tagg', 'slug' => 'tagg'], ['taxonomy_slug' => 'removed', 'slug' => '']];

        // Area is used by the post type, but was not when the page was loaded.
        $list->definitions->saveConnected('news', $loaded, $loaded);
        $this->assertSame(['tagg', 'area', 'unused'], array_keys($list->definitions->getAll()));
        $this->assertSame(['tagg', 'area'], array_keys($list->definitions->getConnected('news')));

        // Removing a row on the page still works.
        $list->definitions->saveConnected('news', [], $loaded);
        $this->assertSame(['area'], array_keys($list->definitions->getConnected('news')));
    }
}
