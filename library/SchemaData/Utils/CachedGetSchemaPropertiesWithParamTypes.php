<?php

declare(strict_types=1);

namespace Municipio\SchemaData\Utils;

/**
 * Remembers schema property types per schema type.
 *
 * Resolving the types reflects the schema class and parses every method
 * docblock, while the result only depends on the class definition.
 */
class CachedGetSchemaPropertiesWithParamTypes implements GetSchemaPropertiesWithParamTypesInterface
{
    /** @var array<string, array<string, array<string>>> */
    private array $propertiesBySchemaType = [];

    public function __construct(
        private GetSchemaPropertiesWithParamTypesInterface $inner,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSchemaPropertiesWithParamTypes(string $schemaType): array
    {
        return $this->propertiesBySchemaType[$schemaType] ??= $this->inner->getSchemaPropertiesWithParamTypes($schemaType);
    }
}
