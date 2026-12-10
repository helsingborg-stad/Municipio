<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\Schema\BaseType;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\SchemaObjectsFilter\SchemaObjectsFilterFromFilterDefinition;
use Municipio\SchemaData\ExternalContent\JsonToSchemaObjects\JsonToSchemaObjectsInterface;
use Municipio\SchemaData\ExternalContent\SourceReaders\FileSystem\Contracts\FileExists;
use Municipio\SchemaData\ExternalContent\SourceReaders\FileSystem\Contracts\FileGetContents;

/**
 * Previews a JSON file source by reading the file and filtering it in memory.
 */
class JsonFileSourcePreview implements SourcePreviewInterface
{
    /**
     * Constructor.
     *
     * @param FileExists&FileGetContents $fileSystem The file system.
     * @param JsonToSchemaObjectsInterface $jsonToSchemaObjects Converts the file content to schema objects.
     * @param int $sampleSize Number of sample objects to return.
     */
    public function __construct(
        private FileExists&FileGetContents $fileSystem,
        private JsonToSchemaObjectsInterface $jsonToSchemaObjects,
        private int $sampleSize = 5,
    ) {}

    /**
     * @inheritDoc
     */
    public function preview(SourceConfigInterface $config): SourcePreviewResult
    {
        $filePath = $config->getSourceJsonFilePath();

        if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'json') {
            throw new ExternalContentException('The source file must be a .json file.');
        }

        if (!$this->fileSystem->fileExists($filePath)) {
            throw new ExternalContentException('Source file not found: ' . $filePath);
        }

        $content = $this->fileSystem->fileGetContents($filePath);

        if (empty($content)) {
            throw new ExternalContentException('Source file is empty: ' . $filePath);
        }

        try {
            $all     = $this->jsonToSchemaObjects->transform($content);
            $matched = (new SchemaObjectsFilterFromFilterDefinition($config->getFilterDefinition()))->filter($all);
        } catch (\JsonException $e) {
            throw new ExternalContentException('Source file is not valid JSON: ' . $e->getMessage(), 0, $e);
        }

        $samples = array_map(
            static fn(BaseType $object) => SourcePreviewResult::createSample($object->toArray()),
            array_slice(array_values($matched), 0, $this->sampleSize),
        );

        return new SourcePreviewResult(count($all), count($matched), $samples);
    }
}
