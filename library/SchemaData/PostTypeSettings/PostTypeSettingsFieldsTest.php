<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PostTypeSettingsFieldsTest extends TestCase
{
    #[TestDox('the settings of a post type are stored under its own options post id')]
    public function testOptionNames(): void
    {
        $this->assertSame('mun_post_type_event', PostTypeSettingsFields::getOptionsPostId('event'));
        $this->assertSame('mun_post_type_event_schema_type', PostTypeSettingsFields::getOptionName('event', 'schema_type'));
        $this->assertSame('mun-post-type-settings-event', PostTypeSettingsFields::getMenuSlug('event'));
    }

    #[TestDox('the post type is read from an options post id of a settings page')]
    public function testTryGetPostTypeFromOptionsPostId(): void
    {
        $this->assertSame('my_event', PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId('mun_post_type_my_event'));
        $this->assertNull(PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId('mun_post_type_'));
        $this->assertNull(PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId('options'));
        $this->assertNull(PostTypeSettingsFields::tryGetPostTypeFromOptionsPostId(12));
    }

    #[TestDox('an option name is split into its post type and field name, also when both contain underscores')]
    public function testTryParseOptionName(): void
    {
        $this->assertSame(['my_event', 'schema_type'], PostTypeSettingsFields::tryParseOptionName('mun_post_type_my_event_schema_type'));
        $this->assertSame(['event', 'source_typesense_api_key'], PostTypeSettingsFields::tryParseOptionName('mun_post_type_event_source_typesense_api_key'));
        $this->assertSame(['event_source', 'source_type'], PostTypeSettingsFields::tryParseOptionName('mun_post_type_event_source_source_type'));
        $this->assertSame(['event', 'filters'], PostTypeSettingsFields::tryParseOptionName('mun_post_type_event_filters'));
    }

    #[TestDox('option names that are not settings are not parsed')]
    public function testTryParseOptionNameOfOtherOptions(): void
    {
        $this->assertNull(PostTypeSettingsFields::tryParseOptionName('mun_post_type_event_unknown'));
        $this->assertNull(PostTypeSettingsFields::tryParseOptionName('mun_post_type__schema_type'));
        $this->assertNull(PostTypeSettingsFields::tryParseOptionName('mun_post_type_schema_type'));
        $this->assertNull(PostTypeSettingsFields::tryParseOptionName('options_post_type_schema_types_0_schema_type'));
    }

    #[TestDox('every source field has a field key')]
    public function testEverySourceFieldHasAKey(): void
    {
        foreach (PostTypeSettingsFields::SOURCE_FIELDS as $fieldName) {
            $this->assertArrayHasKey($fieldName, PostTypeSettingsFields::FIELD_KEYS);
        }
    }
}
