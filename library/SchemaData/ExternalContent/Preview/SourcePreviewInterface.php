<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;

/**
 * Runs a source config against its source without writing anything.
 */
interface SourcePreviewInterface
{
    /**
     * Preview what a sync with the given config would import.
     *
     * @param SourceConfigInterface $config The source config to preview.
     * @return SourcePreviewResult
     * @throws ExternalContentException If the source can not be read or the config is invalid.
     */
    public function preview(SourceConfigInterface $config): SourcePreviewResult;
}
