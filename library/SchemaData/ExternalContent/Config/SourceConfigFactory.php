<?php

namespace Municipio\SchemaData\ExternalContent\Config;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\Acf\FilterRulesValue;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Operator;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition as FilterDefinitionInterface;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Rule;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\RuleSet;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;

/**
 * Factory class for creating SourceConfig instances.
 */
class SourceConfigFactory
{
    /**
     * SourceConfigFactory constructor.
     *
     * @param SchemaDataConfigInterface $schemaDataConfig
     * @param PostTypeSettingsRepositoryInterface $postTypeSettings
     */
    public function __construct(
        private SchemaDataConfigInterface $schemaDataConfig,
        private PostTypeSettingsRepositoryInterface $postTypeSettings,
    ) {}

    /**
     * Create an array of named settings.
     *
     * @return SourceConfig[]
     */
    public function create(): array
    {
        return array_map([$this, 'createSourceConfigsFromNamedSettings'], $this->postTypeSettings->getSourceSettings());
    }

    /**
     * Create a SourceConfig instance from named settings.
     *
     * @param array $namedSettings The named settings array.
     * @return SourceConfigInterface The created SourceConfig instance.
     */
    private function createSourceConfigsFromNamedSettings(array $namedSettings): SourceConfigInterface
    {
        $schemaType = isset($namedSettings['post_type']) ? $this->schemaDataConfig->tryGetSchemaTypeFromPostType($namedSettings['post_type']) ?? '' : '';

        return new SourceConfig(
            $namedSettings['post_type'] ?? '',
            $namedSettings['automatic_import_schedule'] ?? '',
            $schemaType,
            $namedSettings['source_type'] ?? '',
            $namedSettings['source_json_file_path'] ?? '',
            $namedSettings['source_typesense_api_key'] ?? '',
            $namedSettings['source_typesense_protocol'] ?? '',
            $namedSettings['source_typesense_host'] ?? '',
            $namedSettings['source_typesense_port'] ?? '',
            $namedSettings['source_typesense_collection'] ?? '',
            $this->getFilterDefinitionFromNamedSettings(FilterRulesValue::normalize($namedSettings['filters'] ?? [])),
        );
    }

    /**
     * Get filter definition from named filter group settings.
     *
     * An object matches the definition if it matches at least one rule in every group.
     *
     * @param array<array<array{property_path?: string, operator?: string, value?: string}>> $filterGroups
     *        A list of groups, each a list of rules, as stored by the filter rules field.
     * @return FilterDefinitionInterface The filter definition.
     */
    public function getFilterDefinitionFromNamedSettings(array $filterGroups): FilterDefinitionInterface
    {
        $ruleSets = array_map(
            fn(array $rules) => new RuleSet(array_map([$this, 'createRule'], $rules), Relation::OR),
            $filterGroups
        );

        return new FilterDefinition($ruleSets, Relation::AND);
    }

    /**
     * Create a rule from named rule settings.
     *
     * @param array{property_path?: string, operator?: string, value?: string} $rule
     * @return Rule
     */
    private function createRule(array $rule): Rule
    {
        $operator = match ($rule['operator'] ?? null) {
            'NOT_EQUALS' => Operator::NOT_EQUALS,
            'CONTAINS' => Operator::CONTAINS,
            'NOT_CONTAINS' => Operator::NOT_CONTAINS,
            default => Operator::EQUALS,
        };

        return new Rule($rule['property_path'] ?? '', $rule['value'] ?? '', $operator);
    }
}
