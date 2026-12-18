<?php

declare(strict_types=1);

namespace Municipio\SchemaData\Taxonomy\TaxonomiesFromSchemaType;

/**
 * Decorates a taxonomy with an explicit name.
 *
 * The name of a taxonomy is otherwise derived from the schema type and property, and cut at
 * 32 characters, which gives unreadable names for long paths such as `audience.audienceType`.
 */
class TaxonomyWithName extends TaxonomyDecorator
{
    /**
     * @param TaxonomyInterface $inner The decorated taxonomy.
     * @param string $name The taxonomy name to use.
     */
    public function __construct(
        TaxonomyInterface $inner,
        private string $name,
    ) {
        parent::__construct($inner);
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }
}
