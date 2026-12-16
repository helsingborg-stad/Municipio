<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Municipio\TestUtils\InMemoryOptions;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostTypeSettingsWriterTest extends TestCase
{
    #[TestDox('write() stores each setting with its field key reference, and skips unknown fields')]
    public function testWritesSettingsWithFieldKeys(): void
    {
        $options = new InMemoryOptions();

        (new PostTypeSettingsWriter($options))->write(['event' => ['schema_type' => 'Event', 'unknown' => 'x']]);

        $this->assertSame([
            '_mun_post_type_event_schema_type' => PostTypeSettingsFields::FIELD_KEYS['schema_type'],
            'mun_post_type_event_schema_type'  => 'Event',
        ], $options->options);
    }

    #[TestDox('write() keeps a setting that is already stored')]
    public function testKeepsStoredSettings(): void
    {
        $options = new InMemoryOptions(['mun_post_type_event_schema_type' => 'ExhibitionEvent']);

        (new PostTypeSettingsWriter($options))->write(['event' => ['schema_type' => 'Event']]);

        $this->assertSame(['mun_post_type_event_schema_type' => 'ExhibitionEvent'], $options->options);
    }

    #[TestDox('write() throws if a setting could not be written')]
    public function testThrowsWhenWriteFails(): void
    {
        $this->expectException(\RuntimeException::class);

        (new PostTypeSettingsWriter(new InMemoryOptions(failWrites: true)))->write(['event' => ['schema_type' => 'Event']]);
    }
}
