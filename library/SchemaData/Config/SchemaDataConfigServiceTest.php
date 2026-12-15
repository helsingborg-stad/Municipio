<?php

namespace Municipio\SchemaData\Config;

use Municipio\SchemaData\PostTypeSettings\FakePostTypeSettingsRepository;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class SchemaDataConfigServiceTest extends TestCase
{
    #[TestDox('post types with a schema type are enabled')]
    public function testEnabledPostTypes(): void
    {
        $config = new SchemaDataConfigService(new FakePostTypeSettingsRepository([
            'event' => ['schema_type' => 'Event'],
            'page'  => ['schema_type' => ''],
            'post'  => ['source_type' => 'json'],
        ]));

        $this->assertSame(['event'], $config->getEnabledPostTypes());
        $this->assertSame('Event', $config->tryGetSchemaTypeFromPostType('event'));
        $this->assertNull($config->tryGetSchemaTypeFromPostType('page'));
        $this->assertNull($config->tryGetSchemaTypeFromPostType('missing'));
    }
}
