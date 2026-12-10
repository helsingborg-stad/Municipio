<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;

interface SourcePreviewFactoryInterface
{
    /**
     * Create a preview for the given config.
     *
     * @throws ExternalContentException If the source type is not supported.
     */
    public function create(SourceConfigInterface $config): SourcePreviewInterface;
}
