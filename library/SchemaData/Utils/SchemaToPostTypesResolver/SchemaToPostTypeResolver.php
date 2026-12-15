<?php

namespace Municipio\SchemaData\Utils\SchemaToPostTypesResolver;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;
use WpService\Contracts\PostTypeExists;

/**
 * Class SchemaToPostTypeResolver
 * This class resolves the post types associated with a given schema type.
 */
class SchemaToPostTypeResolver implements SchemaToPostTypeResolverInterface
{
    /**
     * SchemaToPostTypeResolver constructor.
     *
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings The schema types of the post types.
     * @param PostTypeExists $wpService The service to check if a post type exists.
     */
    public function __construct(private PostTypeSettingsRepositoryInterface $postTypeSettings, private PostTypeExists $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function resolve(string $schemaType): array
    {
        $postTypes = [];

        foreach ($this->postTypeSettings->getSchemaTypes() as $postType => $rowSchemaType) {
            $row = ['post_type' => $postType, 'schema_type' => $rowSchemaType];
            if ($this->tryGetSchemaTypeFromRow($row) === $schemaType) {
                $postTypes[] = $row['post_type'];
            }
        }

        return $postTypes;
    }

    /**
     * Try to get the schema type from a row.
     *
     * @param array $row The row to check.
     * @return string|null The schema type if found, null otherwise.
     */
    private function tryGetSchemaTypeFromRow(array $row): ?string
    {
        return $this->isValidRow($row) ? $row['schema_type'] : null;
    }

    /**
     * Check if the row is valid.
     *
     * @param array $row The row to check.
     * @return bool True if the row is valid, false otherwise.
     */
    private function isValidRow(array $row): bool
    {
        return
            isset($row['post_type'], $row['schema_type']) &&
            is_string($row['post_type']) &&
            is_string($row['schema_type']) &&
            $this->wpService->postTypeExists($row['post_type']);
    }
}
