<?php

namespace Municipio\SchemaData\ExternalContent\Config;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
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
        'filter_groups',
        'common_rules',
    ];

    private array $filterRulesSubFieldNames = [
        'property_path',
        'operator',
        'value',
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
            $this->getFilterDefinitionFromNamedSettings($namedSettings['filter_groups'], $namedSettings['common_rules']),
        );
    }

    /**
     * Get filter definition from named filter group settings.
     *
     * An object matches the definition if it matches all common rules and all rules in at
     * least one group. The common rules are added to every group, since
     * (A || B) && C matches the same objects as (A && C) || (B && C).
     *
     * @param array<array<array{property_path?: string, operator?: string, value?: string}>> $filterGroups
     *        A list of groups, each a list of rules.
     * @param array<array{property_path?: string, operator?: string, value?: string}> $commonRules
     *        Rules that every matching object must match, whichever group it matches.
     * @return FilterDefinitionInterface The filter definition.
     */
    public function getFilterDefinitionFromNamedSettings(array $filterGroups, array $commonRules = []): FilterDefinitionInterface
    {
        if ($commonRules !== []) {
            // Groups without rules are ignored when filtering, so they must not gain the common rules.
            $groupsWithRules = array_values(array_filter($filterGroups, static fn(array $rules) => $rules !== []));
            $filterGroups    = $groupsWithRules === []
                ? [$commonRules]
                : array_map(static fn(array $rules) => array_merge($rules, $commonRules), $groupsWithRules);
        }

        $ruleSets = array_map(
            fn(array $rules) => new RuleSet(array_map([$this, 'createRule'], $rules), Relation::AND),
            $filterGroups
        );

        return new FilterDefinition($ruleSets);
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

        $options = $this->fetchOptions($groupName, $nbrOfRows, $this->subFieldNames);
        $ruleCountOptions = $this->fetchRuleCountOptions($groupName, $nbrOfRows, $options);
        $settings = array_merge($options, $ruleCountOptions);
        $ruleOptions = $this->fetchRuleOptions($groupName, $nbrOfRows, $settings);
        $settings = array_merge($settings, $ruleOptions);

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
     * Fetch the number of rules in each filter group.
     *
     * @param string $groupName The group name.
     * @param int $nbrOfRows The number of rows.
     * @param array $settings The settings fetched so far.
     * @return array The fetched rule count options.
     */
    private function fetchRuleCountOptions(string $groupName, int $nbrOfRows, array $settings): array
    {
        $optionNames = [];

        foreach (range(0, $nbrOfRows - 1) as $rowIndex) {
            foreach ($this->getFilterGroupIndexes($groupName, $rowIndex, $settings) as $filterGroupIndex) {
                $optionNames[] = "{$groupName}_{$rowIndex}_filter_groups_{$filterGroupIndex}_rules";
            }
        }

        return $optionNames === [] ? [] : $this->wpService->getOptions($optionNames);
    }

    /**
     * Fetch the fields of every common rule and every rule in every filter group.
     *
     * @param string $groupName The group name.
     * @param int $nbrOfRows The number of rows.
     * @param array $settings The settings fetched so far, including rule counts.
     * @return array The fetched rule options.
     */
    private function fetchRuleOptions(string $groupName, int $nbrOfRows, array $settings): array
    {
        $optionNames = [];

        foreach (range(0, $nbrOfRows - 1) as $rowIndex) {
            foreach ($this->getFilterGroupIndexes($groupName, $rowIndex, $settings) as $filterGroupIndex) {
                foreach ($this->getRuleIndexes($groupName, $rowIndex, $filterGroupIndex, $settings) as $ruleIndex) {
                    foreach ($this->filterRulesSubFieldNames as $subFieldName) {
                        $optionNames[] = "{$groupName}_{$rowIndex}_filter_groups_{$filterGroupIndex}_rules_{$ruleIndex}_{$subFieldName}";
                    }
                }
            }
            foreach ($this->getCommonRuleIndexes($groupName, $rowIndex, $settings) as $ruleIndex) {
                foreach ($this->filterRulesSubFieldNames as $subFieldName) {
                    $optionNames[] = "{$groupName}_{$rowIndex}_common_rules_{$ruleIndex}_{$subFieldName}";
                }
            }
        }

        return $optionNames === [] ? [] : $this->wpService->getOptions($optionNames);
    }

    /**
     * Get the indexes of the filter groups of a source row.
     *
     * @return int[]
     */
    private function getFilterGroupIndexes(string $groupName, int $rowIndex, array $settings): array
    {
        $nbrOfFilterGroups = intval($settings["{$groupName}_{$rowIndex}_filter_groups"] ?? 0);
        return $nbrOfFilterGroups > 0 ? range(0, $nbrOfFilterGroups - 1) : [];
    }

    /**
     * Get the indexes of the common rules of a source row.
     *
     * @return int[]
     */
    private function getCommonRuleIndexes(string $groupName, int $rowIndex, array $settings): array
    {
        $nbrOfRules = intval($settings["{$groupName}_{$rowIndex}_common_rules"] ?? 0);
        return $nbrOfRules > 0 ? range(0, $nbrOfRules - 1) : [];
    }

    /**
     * Get the indexes of the rules of a filter group.
     *
     * @return int[]
     */
    private function getRuleIndexes(string $groupName, int $rowIndex, int $filterGroupIndex, array $settings): array
    {
        $nbrOfRules = intval($settings["{$groupName}_{$rowIndex}_filter_groups_{$filterGroupIndex}_rules"] ?? 0);
        return $nbrOfRules > 0 ? range(0, $nbrOfRules - 1) : [];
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

        $rowSettings['filter_groups'] = array_map(
            fn(int $filterGroupIndex) => array_map(
                fn(int $ruleIndex) => $this->buildSingleFilterRule($groupName, $rowIndex, $filterGroupIndex, $ruleIndex, $settings),
                $this->getRuleIndexes($groupName, $rowIndex, $filterGroupIndex, $settings)
            ),
            $this->getFilterGroupIndexes($groupName, $rowIndex, $settings)
        );

        $rowSettings['common_rules'] = array_map(
            fn(int $ruleIndex) => $this->buildFilterRuleSettings("{$groupName}_{$rowIndex}_common_rules_{$ruleIndex}", $settings),
            $this->getCommonRuleIndexes($groupName, $rowIndex, $settings)
        );

        return $rowSettings;
    }

    /**
     * Build single filter rule.
     *
     * @param string $groupName The group name.
     * @param int $rowIndex The row index.
     * @param int $filterGroupIndex The filter group index.
     * @param int $ruleIndex The rule index within the filter group.
     * @param array $settings The settings.
     * @return array The filter rule.
     */
    private function buildSingleFilterRule(string $groupName, int $rowIndex, int $filterGroupIndex, int $ruleIndex, array $settings): array
    {
        return $this->buildFilterRuleSettings("{$groupName}_{$rowIndex}_filter_groups_{$filterGroupIndex}_rules_{$ruleIndex}", $settings);
    }

    /**
     * Build the settings of one filter rule.
     *
     * @param string $prefix The option name prefix of the rule row.
     * @param array $settings The settings.
     * @return array The filter rule.
     */
    private function buildFilterRuleSettings(string $prefix, array $settings): array
    {
        $filterRule = [];

        foreach ($this->filterRulesSubFieldNames as $subFieldName) {
            $key = "{$prefix}_{$subFieldName}";
            if (isset($settings[$key])) {
                $filterRule[$subFieldName] = $settings[$key];
            }
        }

        return $filterRule;
    }
}
