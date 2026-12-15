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
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;

/**
 * Factory class for creating SourceConfig instances.
 */
class SourceConfigFactory
{
    private array $subFieldNames = [
        'post_type',
        'automatic_import_schedule',
        'source_type',
        'source_json_file_path',
        'source_typesense_api_key',
        'source_typesense_protocol',
        'source_typesense_host',
        'source_typesense_port',
        'source_typesense_collection',
        'filters',
    ];


    /**
     * SourceConfigFactory constructor.
     *
     * @param SchemaDataConfigInterface $schemaDataConfig
     * @param GetOption&GetOptions $wpService
     */
    public function __construct(
        private SchemaDataConfigInterface $schemaDataConfig,
        private GetOption&GetOptions $wpService,
    ) {}

    /**
     * Create an array of named settings.
     *
     * @return SourceConfig[]
     */
    public function create(): array
    {
        return array_map([$this, 'createSourceConfigsFromNamedSettings'], $this->getNamedSettingsArray());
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

    /**
     * Get named settings array.
     *
     * @return array The named settings array.
     */
    private function getNamedSettingsArray(): array
    {
        $groupName = 'options_external_content_sources';
        $nbrOfRows = $this->getNumberOfRows($groupName);

        if ($nbrOfRows === 0) {
            return [];
        }

        $settings = $this->fetchOptions($groupName, $nbrOfRows, $this->subFieldNames);

        return $this->buildNamedSettings($groupName, $nbrOfRows, $settings);
    }

    /**
     * Get the number of rows for a group.
     *
     * @param string $groupName The group name.
     * @return int The number of rows.
     */
    private function getNumberOfRows(string $groupName): int
    {
        $nbrOfRows = $this->wpService->getOption($groupName, null);
        return intval($nbrOfRows);
    }

    /**
     * Fetch options from the database.
     *
     * @param string $groupName The group name.
     * @param int $nbrOfRows The number of rows.
     * @param array $subFieldNames The sub field names.
     * @return array The fetched options.
     */
    private function fetchOptions(string $groupName, int $nbrOfRows, array $subFieldNames): array
    {
        $optionNames = [];

        foreach (range(0, $nbrOfRows - 1) as $rowIndex) {
            foreach ($subFieldNames as $subFieldName) {
                $optionNames[] = "{$groupName}_{$rowIndex}_{$subFieldName}";
            }
        }

        return $this->wpService->getOptions($optionNames);
    }

    /**
     * Build named settings.
     *
     * @param string $groupName The group name.
     * @param int $nbrOfRows The number of rows.
     * @param array $settings The settings.
     * @return array The named settings.
     */
    private function buildNamedSettings(string $groupName, int $nbrOfRows, array $settings): array
    {
        $namedSettings = [];

        foreach (range(0, $nbrOfRows - 1) as $rowIndex) {
            $namedSettings[] = $this->buildRowSettings($groupName, $rowIndex, $settings);
        }

        return $namedSettings;
    }

    /**
     * Build row settings.
     *
     * @param string $groupName The group name.
     * @param int $rowIndex The row index.
     * @param array $settings The settings.
     * @return array The row settings.
     */
    private function buildRowSettings(string $groupName, int $rowIndex, array $settings): array
    {
        $rowSettings = [];

        foreach ($this->subFieldNames as $subFieldName) {
            if (isset($settings["{$groupName}_{$rowIndex}_{$subFieldName}"])) {
                $rowSettings[$subFieldName] = $settings["{$groupName}_{$rowIndex}_{$subFieldName}"];
            }
        }

        // Until the V75 upgrade has run, the filter rules are only stored in the legacy format.
        if (($rowSettings['filters'] ?? false) === false) {
            $rowSettings['filters'] = (new LegacyFilterRules($this->wpService))
                ->getFilterGroups("{$groupName}_{$rowIndex}") ?? [];
        }

        return $rowSettings;
    }
}
