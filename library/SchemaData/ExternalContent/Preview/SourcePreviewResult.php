<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

/**
 * The outcome of a dry run against an external content source.
 */
class SourcePreviewResult
{
    /**
     * Constructor.
     *
     * @param int $total Number of objects in the source before filtering.
     * @param int $matched Number of objects that match the filter.
     * @param string $query The query sent to the source, if any (e.g. Typesense filter_by).
     */
    public function __construct(
        public readonly int $total,
        public readonly int $matched,
        public readonly string $query = '',
    ) {}
}
