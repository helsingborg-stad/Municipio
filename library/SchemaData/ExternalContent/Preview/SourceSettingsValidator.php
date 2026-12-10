<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use WpService\Contracts\__;

/**
 * Validates unsaved source settings before they are used to read a source.
 */
class SourceSettingsValidator
{
    /**
     * Constructor.
     */
    public function __construct(
        private SchemaDataConfigInterface $schemaDataConfig,
        private __ $wpService,
    ) {}

    /**
     * Validate the settings.
     *
     * @return string[] Error messages, empty when valid.
     */
    public function validate(SourceSettings $settings): array
    {
        return array_merge(
            $this->validatePostType($settings->get('post_type')),
            $this->validateRequiredSourceFields($settings),
            $this->validateRules($settings->getRules()),
        );
    }

    /**
     * @return string[]
     */
    private function validatePostType(string $postType): array
    {
        if ($postType === '') {
            return [$this->wpService->__('Choose a post type.', 'municipio')];
        }

        if ($this->schemaDataConfig->tryGetSchemaTypeFromPostType($postType) === null) {
            return [$this->wpService->__('The post type has no schema type.', 'municipio')];
        }

        return [];
    }

    /**
     * @return string[]
     */
    private function validateRequiredSourceFields(SourceSettings $settings): array
    {
        $required = match ($settings->get('source_type')) {
            'json' => ['source_json_file_path' => $this->wpService->__('Enter a file path.', 'municipio')],
            'typesense' => [
                'source_typesense_host'       => $this->wpService->__('Enter a host name.', 'municipio'),
                'source_typesense_port'       => $this->wpService->__('Enter a port.', 'municipio'),
                'source_typesense_collection' => $this->wpService->__('Enter a collection.', 'municipio'),
            ],
            default => ['source_type' => $this->wpService->__('Choose a source type.', 'municipio')],
        };

        return array_values(array_filter(
            $required,
            static fn(string $key) => $settings->get($key) === '',
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * @return string[]
     */
    private function validateRules(array $rules): array
    {
        $errors = [];

        foreach ($rules as $index => $rule) {
            if ($rule['property_path'] === '') {
                // translators: %d: position of the filter rule, starting at 1.
                $errors[] = sprintf($this->wpService->__('Rule %d is missing a property path.', 'municipio'), $index + 1);
            }
        }

        return $errors;
    }
}
