<?php

namespace Municipio\SchemaData\Helper;

use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class GetSchemaTypeTest extends TestCase
{
    #[TestDox('getSchemaTypesInUse() returns every post type that has a schema type, with its schema type.')]
    public function testGetSchemaTypesInUse()
    {
        GetSchemaType::setPostTypeSettings(new FakePostTypeSettingsRepository([
            'post_type_1' => ['schema_type' => 'schema_type_1'],
            'post_type_2' => ['schema_type' => ''],
        ]));

        $this->assertSame(
            [['post_type' => 'post_type_1', 'schema_type' => 'schema_type_1']],
            GetSchemaType::getSchemaTypesInUse()
        );
    }

    #[TestDox('getSchemaTypeFromPostType() returns the schema type of the post type, or false if it has none.')]
    public function testGetSchemaTypeFromPostType()
    {
        GetSchemaType::setPostTypeSettings(new FakePostTypeSettingsRepository([
            'post_type_1' => ['schema_type' => 'schema_type_1'],
        ]));

        $this->assertSame('schema_type_1', GetSchemaType::getSchemaTypeFromPostType('post_type_1'));
        $this->assertFalse(GetSchemaType::getSchemaTypeFromPostType('post_type_2'));
    }

    #[TestDox('getPostTypesFromSchemaType() returns an array of post types associated with the given schema type.')]
    public function testGetPostTypesFromSchemaType()
    {
        GetSchemaType::setPostTypeSettings(new FakePostTypeSettingsRepository([
            'post_type_1' => ['schema_type' => 'schema_type_1'],
            'post_type_2' => ['schema_type' => 'schema_type_1'],
            'post_type_3' => ['schema_type' => 'schema_type_2'],
        ]));

        $postTypes = GetSchemaType::getPostTypesFromSchemaType('schema_type_1');

        $this->assertEquals(['post_type_1', 'post_type_2'], $postTypes);
    }
}
