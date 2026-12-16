<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

/**
 * Reads the settings that each post type has on its own settings page.
 */
interface PostTypeSettingsRepositoryInterface
{
    /**
     * Gets the settings of every post type that has any.
     *
     * @return array<string, array<string, mixed>> Settings by post type, named as on the settings page.
     */
    public function getAll(): array;

    /**
     * Gets the settings of a post type.
     *
     * @return array<string, mixed> The settings, named as on the settings page.
     */
    public function get(string $postType): array;

    /**
     * Whether an on/off setting of a post type is turned on.
     */
    public function isEnabled(string $postType, string $fieldName): bool;

    /**
     * Gets the schema type of every post type that has one.
     *
     * @return array<string, string> Schema types by post type.
     */
    public function getSchemaTypes(): array;

    /**
     * Gets the external content source of every post type that has a schema type and a source.
     *
     * @return array<array<string, mixed>> The source settings, each with its post type as post_type.
     */
    public function getSourceSettings(): array;
}
