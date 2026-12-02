<?php

namespace Municipio\SchemaData\ExternalContent\WpPostArgsFromSchemaObject;

use Municipio\Schema\BaseType;

/**
 * Class DateDecorator
 */
class DateDecorator implements WpPostArgsFromSchemaObjectInterface
{
    /**
     * DateDecorator constructor.
     *
     * @param WpPostArgsFromSchemaObjectInterface $inner
     */
    public function __construct(private WpPostArgsFromSchemaObjectInterface $inner)
    {
    }

    /**
     * @inheritDoc
     */
    public function transform(BaseType $schemaObject): array
    {
        return array_merge(
            $this->inner->transform($schemaObject),
            $this->getPostDateArgs($schemaObject),
            ['post_modified' => $schemaObject['dateModified'] ?? null]
        );
    }

    /**
     * Get post date args.
     *
     * Falls back to the current UTC time when datePublished is missing. Letting WordPress
     * default to local time is ambiguous during DST changes and can turn the post into 'future'.
     *
     * @param BaseType $schemaObject
     * @return array
     */
    private function getPostDateArgs(BaseType $schemaObject): array
    {
        if (!empty($schemaObject['datePublished'])) {
            return ['post_date' => $schemaObject['datePublished']];
        }

        return ['post_date_gmt' => gmdate('Y-m-d H:i:s')];
    }
}
