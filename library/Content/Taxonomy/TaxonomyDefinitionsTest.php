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

    #[TestDox('changing a shared taxonomy keeps its label and other post types')]
    public function testChangeShared(): void
    {
        $list = InMemoryTaxonomies::create(self::ROWS);

        $list->definitions->saveConnected('page', [['label' => 'TAGG', 'slug' => 'new', 'public' => '1', 'connected_post_types' => ['x']]]);

        $this->assertSame(['label' => 'Tagg', 'slug' => 'new', 'public' => '1', 'connected_post_types' => ['news', 'page']], $list->rows[0]);
        $this->assertCount(3, $list->rows);
    }

    #[TestDox('a new taxonomy is connected to the post type')]
    public function testAdd(): void
    {
        $list = InMemoryTaxonomies::create([]);

        $list->definitions->saveConnected('page', [['label' => ' New ', 'slug' => 'new'], ['label' => '']]);

        $this->assertSame([['label' => 'New', 'connected_post_types' => ['page'], 'slug' => 'new']], $list->rows);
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
}
