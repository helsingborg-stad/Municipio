<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Municipio\Content\Taxonomy\PostTypeTaxonomiesTab;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostTypeSettingsFieldGroupTest extends TestCase
{
    private const JSON_FILE = __DIR__ . '/../../AcfFields/json/post-type-settings.json';
    private const PHP_FILE  = __DIR__ . '/../../AcfFields/php/post-type-settings.php';

    #[TestDox('the field group has the key, fields and location the settings are read with')]
    public function testFieldGroupMatchesSettings(): void
    {
        $group  = $this->getJsonGroup();
        $fields = array_column(array_filter($group['fields'], fn($field) => $field['type'] !== 'tab'), 'key', 'name');

        $this->assertSame(PostTypeSettingsFields::FIELD_GROUP_KEY, $group['key']);
        $this->assertEqualsCanonicalizing(PostTypeSettingsFields::FIELD_KEYS + PostTypeSettingsFields::TAXONOMY_FIELDS, $fields);
        $this->assertSame(PostTypeSettingsFields::LOCATION_VALUE, $group['location'][0][0]['value']);
    }

    #[TestDox('the import fields are shown only when a schema type is set')]
    public function testExternalContentFieldsRequireSchemaType(): void
    {
        $fields = array_column($this->getJsonGroup()['fields'], null, 'name');

        foreach (PostTypeSettingsFields::SOURCE_FIELDS as $fieldName) {
            $fieldKeys = array_column(array_merge(...$fields[$fieldName]['conditional_logic']), 'field');
            $this->assertContains(PostTypeSettingsFields::FIELD_KEYS['schema_type'], $fieldKeys, $fieldName);
        }
    }

    #[TestDox('the fields of each tab are the ones that are filtered by tab')]
    public function testFieldsOfPostTypeTab(): void
    {
        $fields = $this->getJsonGroup()['fields'];
        $keys   = array_column($fields, 'key');
        $start  = array_search(PostTypeSettingsFields::POST_TYPE_TAB_KEY, $keys, strict: true) + 1;
        $names  = array_column(array_slice($fields, $start, count(PostTypeSettingsFields::REGISTRATION_FIELDS)), 'name');

        $this->assertSame(1, $start, 'The Post type tab is first.');
        $this->assertSame(PostTypeSettingsFields::REGISTRATION_FIELDS, $names);
        $this->assertSame('tab', $fields[$start + count($names)]['type']);
    }

    #[TestDox('the Taxonomies tab has the fields that are loaded and saved, and saves removals before connections')]
    public function testFieldsOfTaxonomiesTab(): void
    {
        $fields    = array_column($this->getJsonGroup()['fields'], null, 'key');
        $keys      = array_keys($fields);
        $start     = array_search(PostTypeSettingsFields::TAXONOMIES_TAB_KEY, $keys, strict: true);
        $rowFields = array_column($fields[PostTypeSettingsFields::TAXONOMY_FIELDS['taxonomies']]['sub_fields'], 'key', 'name');

        $this->assertSame(array_values(PostTypeSettingsFields::TAXONOMY_FIELDS), array_slice($keys, $start + 1, 2));
        $this->assertSame('tab', $fields[$keys[$start + 3]]['type']);
        $this->assertEquals(PostTypeTaxonomiesTab::ROW_FIELDS + ['' => PostTypeTaxonomiesTab::USED_BY_FIELD_KEY], $rowFields);
    }

    #[TestDox('the php and json exports of the field group are identical')]
    public function testPhpAndJsonFieldsAreIdentical(): void
    {
        $script = <<<'PHP'
            function __($text, $domain = '') { return $text; }
            function acf_add_local_field_group($group) { $GLOBALS['fieldGroup'] = $group; }
            require $argv[1];
            echo json_encode($GLOBALS['fieldGroup'], JSON_THROW_ON_ERROR);
            PHP;
        $process = proc_open(
            [PHP_BINARY, '-r', $script, self::PHP_FILE],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $this->assertIsResource($process);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame($this->getJsonGroup(), json_decode($output, true, 512, JSON_THROW_ON_ERROR));
    }

    private function getJsonGroup(): array
    {
        return json_decode(file_get_contents(self::JSON_FILE), true, 512, JSON_THROW_ON_ERROR)[0];
    }
}
