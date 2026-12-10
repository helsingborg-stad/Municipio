<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\Transforms\FilterDefinitionToTypesenseParams;
use Municipio\SchemaData\ExternalContent\JsonToSchemaObjects\JsonToSchemaObjectsFactory;
use Municipio\SchemaData\ExternalContent\SourceReaders\FileSystem\FileSystem;
use Municipio\SchemaData\ExternalContent\SourceReaders\HttpApi\TypesenseApi\TypesenseApi;
use WpService\Contracts\EscHtml;
use WpService\Contracts\WpRemoteGet;

/**
 * Picks the preview implementation for a source config.
 */
class SourcePreviewFactory implements SourcePreviewFactoryInterface
{
    /**
     * Constructor.
     */
    public function __construct(
        private WpRemoteGet&EscHtml $wpService,
    ) {}

    /**
     * @inheritDoc
     */
    public function create(SourceConfigInterface $config): SourcePreviewInterface
    {
        return match ($config->getSourceType()) {
            'json' => new JsonFileSourcePreview(new FileSystem(), (new JsonToSchemaObjectsFactory())->create()),
            'typesense' => new TypesenseSourcePreview(new TypesenseSearch(new TypesenseApi($config, $this->wpService)), new FilterDefinitionToTypesenseParams()),
            default => throw new ExternalContentException('Unknown source type: ' . $config->getSourceType()),
        };
    }
}
