<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\Config\SourceConfig;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigFactory;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;

/**
 * Creates a source config from unsaved source settings.
 */
class SourceConfigFromSettings
{
    /**
     * Constructor.
     */
    public function __construct(
        private SourceConfigFactory $sourceConfigFactory,
        private SchemaDataConfigInterface $schemaDataConfig,
    ) {}

    /**
     * Create the config.
     */
    public function create(SourceSettings $settings): SourceConfigInterface
    {
        $postType = $settings->get('post_type');

        return new SourceConfig(
            $postType,
            '',
            $this->schemaDataConfig->tryGetSchemaTypeFromPostType($postType) ?? '',
            $settings->get('source_type'),
            $settings->get('source_json_file_path'),
            $settings->get('source_typesense_api_key'),
            $settings->get('source_typesense_protocol') ?: 'https',
            $settings->get('source_typesense_host'),
            $settings->get('source_typesense_port'),
            $settings->get('source_typesense_collection'),
            $this->sourceConfigFactory->getFilterDefinitionFromNamedSettings($settings->getRules(), $settings->getRelation()),
        );
    }
}
