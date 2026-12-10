<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\SourceReaders\HttpApi\ApiGET;

/**
 * Runs a single Typesense search and returns the decoded response body.
 */
class TypesenseSearch
{
    /**
     * Constructor.
     */
    public function __construct(
        private ApiGET $api,
    ) {}

    /**
     * Run a search for all documents with the given extra GET params.
     *
     * @param string $params Extra GET params, e.g. "per_page=5&filter_by=...".
     * @return array The decoded response body.
     * @throws ExternalContentException If the request fails.
     */
    public function search(string $params): array
    {
        try {
            $response = $this->api->get('?q=*&page=1&' . $params);
        } catch (\RuntimeException $e) {
            throw new ExternalContentException('Could not connect to Typesense: ' . $e->getMessage(), 0, $e);
        }

        $body = json_decode($response->getRawBody(), true);

        if ($response->getStatusCode() !== 200) {
            $message = is_string($body['message'] ?? null) ? ' ' . $body['message'] : '';
            throw new ExternalContentException(sprintf('Typesense responded with status %d.', $response->getStatusCode()) . $message);
        }

        if (!is_array($body)) {
            throw new ExternalContentException('Typesense returned a response that is not valid JSON.');
        }

        return $body;
    }
}
