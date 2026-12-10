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
     * @param array<array{name: string, id: string, data: array}> $samples The first matching objects.
     * @param string $query The query sent to the source, if any (e.g. Typesense filter_by).
     */
    public function __construct(
        private int $total,
        private int $matched,
        private array $samples,
        private string $query = '',
    ) {}

    /**
     * Get the result as an array suitable for a JSON response.
     *
     * @return array{total: int, matched: int, samples: array, query: string}
     */
    public function toArray(): array
    {
        return [
            'total'   => $this->total,
            'matched' => $this->matched,
            'samples' => $this->samples,
            'query'   => $this->query,
        ];
    }

    /**
     * Create a sample entry from a source object.
     *
     * @param array $data The object as an array.
     * @return array{name: string, id: string, data: array}
     */
    public static function createSample(array $data): array
    {
        $name = $data['name'] ?? $data['title'] ?? $data['headline'] ?? '';

        return [
            'name' => is_scalar($name) ? (string) $name : '',
            'id'   => is_scalar($data['@id'] ?? null) ? (string) $data['@id'] : '',
            'data' => $data,
        ];
    }
}
