<?php

namespace Municipio\SchemaData\Utils;

use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class SchemaTypesInUseTest extends TestCase
{
    #[TestDox('returns each schema type that a post type has, once')]
    public function testReturnsEachSchemaTypeOnce()
    {
        $schemaTypesInUse = new SchemaTypesInUse(new FakePostTypeSettingsRepository([
            'event'      => ['schema_type' => 'Event'],
            'exhibition' => ['schema_type' => 'Event'],
            'place'      => ['schema_type' => 'Place'],
            'page'       => ['schema_type' => ''],
        ]));

        $this->assertSame(['Event', 'Place'], $schemaTypesInUse->getSchemaTypesInUse());
    }
}
