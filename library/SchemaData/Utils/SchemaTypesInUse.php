<?php

namespace Municipio\SchemaData\Utils;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;
use Municipio\SchemaData\Utils\Contracts\SchemaTypesInUseInterface;

/**
 * SchemaTypesInUse.
 *
 * Class to get all schema types in use.
 * A schema type in use is a schema type that is connected to a post type.
 */
class SchemaTypesInUse implements SchemaTypesInUseInterface
{
    /**
     * SchemaTypesInUse constructor.
     *
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings
     */
    public function __construct(private PostTypeSettingsRepositoryInterface $postTypeSettings)
    {
    }

    /**
     * @inheritDoc
     */
    public function getSchemaTypesInUse(): array
    {
        return array_values(array_unique($this->postTypeSettings->getSchemaTypes()));
    }
}
