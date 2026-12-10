<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\Transforms\Contracts\FilterDefinitionToString;

/**
 * Previews a Typesense source using two small searches: one with the filter
 * (matching count and samples) and one without (total count).
 */
class TypesenseSourcePreview implements SourcePreviewInterface
{
    /**
     * Constructor.
     *
     * @param TypesenseSearch $typesense Searches the Typesense collection of the config being previewed.
     * @param FilterDefinitionToString $filterToParams Transforms the filter into Typesense GET params.
     * @param int $sampleSize Number of sample objects to return.
     */
    public function __construct(
        private TypesenseSearch $typesense,
        private FilterDefinitionToString $filterToParams,
        private int $sampleSize = 5,
    ) {}

    /**
     * @inheritDoc
     */
    public function preview(SourceConfigInterface $config): SourcePreviewResult
    {
        try {
            $filterParams = $this->filterToParams->transform($config->getFilterDefinition());
        } catch (\InvalidArgumentException) {
            throw new ExternalContentException('The filter can never match any object. Check rules that contradict each other or values without any words.');
        }

        $filtered = $this->typesense->search('per_page=' . $this->sampleSize . ($filterParams !== '' ? '&' . $filterParams : ''));
        $total    = $filterParams === '' || $filterParams === 'filter_by=' ? $filtered : $this->typesense->search('per_page=1');

        $samples = array_map(
            static fn(array $hit) => SourcePreviewResult::createSample(self::withoutTypesenseId($hit['document'] ?? [])),
            array_filter($filtered['hits'] ?? [], 'is_array'),
        );

        return new SourcePreviewResult(
            (int) ($total['found'] ?? 0),
            (int) ($filtered['found'] ?? 0),
            array_values($samples),
            $this->getFilterByFromParams($filterParams),
        );
    }

    /**
     * Get the decoded filter_by value from a GET params string.
     */
    private function getFilterByFromParams(string $params): string
    {
        parse_str($params, $parsed);

        return is_string($parsed['filter_by'] ?? null) ? $parsed['filter_by'] : '';
    }

    /**
     * Remove the Typesense internal id from a document.
     */
    private static function withoutTypesenseId(array $document): array
    {
        unset($document['id']);

        return $document;
    }
}
