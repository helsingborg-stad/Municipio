<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

/**
 * Derives the schema types and external content sources from the settings of every post type.
 */
abstract class AbstractPostTypeSettingsRepository implements PostTypeSettingsRepositoryInterface
{
    /**
     * @inheritDoc
     */
    public function get(string $postType): array
    {
        return $this->getAll()[$postType] ?? [];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(string $postType, string $fieldName): bool
    {
        return in_array($this->get($postType)[$fieldName] ?? null, [true, 1, '1'], true);
    }

    /**
     * @inheritDoc
     */
    public function getSchemaTypes(): array
    {
        $schemaTypes = [];

        foreach ($this->getAll() as $postType => $fields) {
            $schemaType = $fields[PostTypeSettingsFields::SCHEMA_TYPE] ?? null;

            if (is_string($schemaType) && $schemaType !== '') {
                $schemaTypes[$postType] = $schemaType;
            }
        }

        return $schemaTypes;
    }

    /**
     * @inheritDoc
     */
    public function getSourceSettings(): array
    {
        $sources = [];

        foreach (array_keys($this->getSchemaTypes()) as $postType) {
            $fields     = $this->get($postType);
            $sourceType = $fields[PostTypeSettingsFields::SOURCE_TYPE] ?? null;

            if (!is_string($sourceType) || $sourceType === '') {
                continue;
            }

            $sources[] = [
                'post_type' => $postType,
                ...array_intersect_key($fields, array_flip(PostTypeSettingsFields::SOURCE_FIELDS)),
            ];
        }

        return $sources;
    }
}
