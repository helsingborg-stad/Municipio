<?php

declare(strict_types=1);

namespace Municipio\Content\Taxonomy;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\TestUtils\InMemoryTaxonomies;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostTypeTaxonomiesTabTest extends TestCase
{
    private const KEY      = PostTypeTaxonomiesTab::SLUG_FIELD_KEY;
    private const LABEL    = PostTypeTaxonomiesTab::ROW_FIELDS['label'];
    private const SLUG     = PostTypeTaxonomiesTab::ROW_FIELDS['slug'];
    private const USED_BY  = PostTypeTaxonomiesTab::USED_BY_FIELD_KEY;
    private const LIST_KEY = PostTypeSettingsFields::TAXONOMY_FIELDS['taxonomies'];
    private const CONNECT  = PostTypeSettingsFields::TAXONOMY_FIELDS['connect_taxonomies'];

    private InMemoryTaxonomies $list;

    protected function setUp(): void
    {
        $this->list = InMemoryTaxonomies::create([
            ['label' => 'Tagg', 'slug' => 'tagg', 'connected_post_types' => ['news', 'page', 'gone']],
            ['label' => 'Area', 'slug' => 'area', 'connected_post_types' => ['news']],
            ['label' => 'Unused', 'slug' => '', 'connected_post_types' => []],
        ]);
    }

    protected function tearDown(): void
    {
        unset($_POST['_acf_post_id'], $_POST[PostTypeTaxonomiesTab::LOADED_ROWS_INPUT]);
    }

    #[TestDox('each taxonomy of the post type is a row that names the other post types that use it')]
    public function testLoadRows(): void
    {
        $rows = $this->tab()->loadRows(false, 'mun_post_type_news');

        $this->assertSame(['tagg', 'area'], array_column($rows, self::KEY));
        $this->assertSame(['Tagg', 'Area'], array_column($rows, self::LABEL));
        $this->assertStringContainsString('Also used by: Pages, gone.', $rows[0][self::USED_BY]);
        $this->assertStringContainsString('only disconnects', $rows[0][self::USED_BY]);
        $this->assertStringContainsString('Only used by this post type', $rows[1][self::USED_BY]);
        $this->assertFalse($this->tab()->loadRows(false, 'options'));
    }

    #[TestDox('rows are saved to the shared list, and not to the post type')]
    public function testSaveRows(): void
    {
        $value = ['row-0' => [self::KEY => 'tagg', self::LABEL => 'Tags', self::SLUG => 'new'], 'acfcloneindex' => [self::KEY => 'Clone']];

        $this->assertTrue($this->tab()->save(null, $value, 'mun_post_type_news', ['key' => self::LIST_KEY]));
        $this->assertSame(['Tags', 'Unused'], array_column($this->list->rows, 'label'));
        $this->assertSame('new', $this->list->rows[0]['slug']);
    }

    #[TestDox('chosen taxonomies are connected to the post type')]
    public function testSaveConnections(): void
    {
        $this->assertTrue($this->tab()->save(null, ['area'], 'mun_post_type_page', ['key' => self::CONNECT]));
        $this->assertTrue($this->tab()->save(null, '', 'mun_post_type_page', ['key' => self::CONNECT]));
        $this->assertSame(['news', 'page'], $this->list->rows[1]['connected_post_types']);
    }

    #[TestDox('only what differs from the rows that were rendered is saved')]
    public function testSavesChangesOnly(): void
    {
        $tab  = $this->tab();
        $rows = $tab->loadRows(false, 'mun_post_type_page');

        ob_start();
        $tab->renderLoadedRows(['value' => $rows]);
        preg_match('/name="([^"]+)" value="([^"]+)"/', (string) ob_get_clean(), $input);
        $_POST[$input[1]] = htmlspecialchars_decode($input[2]);

        $this->list->rows[0]['slug'] = 'changed-elsewhere';
        $tab->save(null, [[self::LABEL => 'Tags'] + $rows[0]], 'mun_post_type_page', ['key' => self::LIST_KEY]);

        $this->assertSame('Tags', $this->list->rows[0]['label']);
        $this->assertSame('changed-elsewhere', $this->list->rows[0]['slug']);
    }

    #[TestDox('other fields and pages are saved by ACF')]
    public function testOtherFieldsAreNotSaved(): void
    {
        $this->assertNull($this->tab()->save(null, [], 'mun_post_type_news', ['key' => 'field_other']));
        $this->assertNull($this->tab()->save(null, [], 'options', ['key' => self::LIST_KEY]));
        $this->assertCount(3, $this->list->rows);
    }

    #[TestDox('the taxonomies that can be connected name the post types that use them')]
    public function testChoices(): void
    {
        $fields = [['key' => 'first'], ['key' => self::CONNECT, 'choices' => []]];

        $this->assertSame(
            ['area' => 'Area (used by: News)', 'unused' => 'Unused (not used)'],
            $this->tab()->addChoices($fields, 'mun_post_type_page')[1]['choices']
        );

        $this->list->rows = [];
        $this->assertSame([['key' => 'first']], $this->tab()->addChoices($fields, 'mun_post_type_page'));
        $this->assertSame($fields, $this->tab()->addChoices($fields, 'options'));
    }

    #[TestDox('taxonomies that would replace another one are stopped')]
    public function testValidation(): void
    {
        $_POST['_acf_post_id'] = 'mun_post_type_page';
        $validate              = fn (string ...$labels) => $this->tab()->validateRows(true, array_map(fn ($label) => [self::KEY => $label], $labels));

        $this->assertTrue($validate('Tagg', 'New'));
        $this->assertTrue($validate('', ''), 'ACF stops an empty slug.');
        $this->assertStringContainsString('more than once', $validate('New', 'new'));
        $this->assertStringContainsString('"Area" already exists', $validate('Area'));
        $this->assertStringContainsString('cannot be used', $validate('Category'));
        $this->assertStringContainsString('cannot be used', $validate(str_repeat('a', 33)));
        $this->assertTrue($this->tab()->validateRows(true, ''));
    }

    #[TestDox('the slug of a saved taxonomy is locked, and a new row has no notice')]
    public function testPreparedFields(): void
    {
        $this->assertSame(1, $this->tab()->lockSavedSlug(['value' => 'Tagg'])['readonly']);
        $this->assertArrayNotHasKey('readonly', $this->tab()->lockSavedSlug(['value' => '']));
        $this->assertSame('Notice', $this->tab()->showUsedBy(['value' => 'Notice'])['message']);
        $this->assertFalse($this->tab()->showUsedBy(['value' => '']));
    }

    private function tab(): PostTypeTaxonomiesTab
    {
        $names = ['news' => 'News', 'page' => 'Pages'];

        return new PostTypeTaxonomiesTab($this->list->definitions, new FakeWpService([
            'getPostTypeObject' => static function (string $postType) use ($names): ?\WP_Post_Type {
                if (!isset($names[$postType])) {
                    return null;
                }

                $object         = (new \ReflectionClass(\WP_Post_Type::class))->newInstanceWithoutConstructor();
                $object->labels = (object) ['name' => $names[$postType]];

                return $object;
            },
            'taxonomyExists'    => static fn (string $taxonomy): bool => in_array($taxonomy, ['category', 'tagg'], true),
            'wpUnslash'         => static fn ($value) => $value,
            'escAttr'           => static fn (string $text): string => htmlspecialchars($text),
            'escHtml'           => static fn (string $text): string => $text,
            '__'                => static fn (string $text): string => $text,
        ]));
    }
}
