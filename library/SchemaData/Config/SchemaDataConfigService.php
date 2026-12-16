<?php

namespace Municipio\SchemaData\Config;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;

/**
 * Schema data config.
 */
class SchemaDataConfigService implements SchemaDataConfigInterface
{
    /**
     * Constructor.
     */
    public function __construct(private PostTypeSettingsRepositoryInterface $postTypeSettings)
    {
    }

    /**
     * Get enabled post types.
     *
     * @return array
     */
    public function getEnabledPostTypes(): array
    {
        return array_keys($this->postTypeSettings->getSchemaTypes());
    }

    /**
     * Try to get schema type from post type.
     *
     * @param string $postType
     * @return string|null
     */
    public function tryGetSchemaTypeFromPostType(string $postType): ?string
    {
        return $this->postTypeSettings->getSchemaTypes()[$postType] ?? null;
    }
}
