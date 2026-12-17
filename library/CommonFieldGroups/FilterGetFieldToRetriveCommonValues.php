<?php

namespace Municipio\CommonFieldGroups;

use Municipio\Helper\SiteSwitcher\SiteSwitcher;
use WpService\WpService;
use AcfService\AcfService;
use Municipio\HooksRegistrar\Hookable;
use Municipio\CommonFieldGroups\CommonFieldGroupsConfigInterface;
use Municipio\CommonFieldGroups\SubFieldValueResolver\SubFieldValueResolverInterface;
use Municipio\Helper\SiteSwitcher\SiteSwitcherInterface;

/**
 * FilterGetFieldToRetriveCommonValues
 *
 * This class is responsible for filtering fields to retrieve common values.
 *
 * This class will need some extensive refactoring in the future. Also tests will need to be written.
 * The debug function will be removed after release validation.
 *
 * @category Municipio
 */

class FilterGetFieldToRetriveCommonValues implements Hookable
{
    private array $fieldsToFilter      = [];
    private array $fieldsKeyValueStore = [];
    private array $acfValueStore       = [];

    /**
     * Constructor.
     */
    public function __construct(
        private WpService $wpService,
        private AcfService $acfService,
        private SiteSwitcherInterface $siteSwitcher,
        private CommonFieldGroupsConfigInterface $config,
        private SubFieldValueResolverInterface $subFieldValueResolver
    ) {
    }

    /**
     * Add hooks
     *
     * @return void
     */
    public function addHooks(): void
    {
        $this->wpService->addAction('init', [$this, 'initializeFieldsToFilter'], 15);
    }

    /**
     * Initialize fields to filter
     *
     * @param array $queryParams
     * @return void
     */
    public function initializeFieldsToFilter(): void
    {
        $this->populateFieldsToFilter();
        $this->populateFieldValues();
        $this->applyFiltersToFields();
    }

    /**
     * Populate fields to filter
     *
     * @return void
     */
    private function populateFieldsToFilter(): void
    {
        $acfGroupKeys = $this->config->getAcfFieldGroupsToFilter();

        foreach ($acfGroupKeys as $groupData) {
            $groupId = $groupData[$this->config->getOptionsSelectFieldKey()] ?? null;
            if (!is_string($groupId) || !$this->shouldFilterFieldGroup($groupData)) {
                continue;
            }

            foreach ($this->getFieldsForGroup($groupId) as $field) {
                $field['_common_field_group_source_site_id'] = $this->config->getSourceSiteId($groupData);
                $this->fieldsToFilter[]                      = $field;
            }
        }
    }

    /**
     * Populate field values
     *
     * @return void
     */
    private function populateFieldValues(): void
    {
        // Group fields by source site so each site is only switched to once,
        // keeping each field's position in the configuration.
        $fieldsBySourceSite = [];
        foreach ($this->fieldsToFilter as $index => $field) {
            $sourceSiteId = $field['_common_field_group_source_site_id'];
            unset($field['_common_field_group_source_site_id']);

            $fieldsBySourceSite[$sourceSiteId][$index] = $field;
        }

        $valuesByIndex = [];
        foreach ($fieldsBySourceSite as $sourceSiteId => $fields) {
            $this->siteSwitcher->runInSite($sourceSiteId, function () use ($fields, &$valuesByIndex) {
                foreach ($fields as $index => $field) {
                    $valuesByIndex[$index] = $this->fetchFieldValue($field);
                }
            });
        }

        // Merge in configuration order, so later groups win like before.
        ksort($valuesByIndex);
        foreach ($valuesByIndex as $values) {
            $this->fieldsKeyValueStore = array_merge($this->fieldsKeyValueStore, $values);
        }
    }

    /**
     * Skip a field group when the current network's main site is its source.
     */
    private function shouldFilterFieldGroup(array $fieldGroup): bool
    {
        return !$this->wpService->isMainSite()
            || $this->config->getSourceSiteId($fieldGroup) !== $this->wpService->getMainSiteId();
    }

    /**
     * Fetch field value
     *
     * @param array $field
     * @return array<string, mixed> The values keyed by option name
     */
    private function fetchFieldValue(array $field): array
    {
        $baseKey         = $field['name'];
        $optionKey       = "options_" . $field['name'];
        $acfFieldMetaKey = "_options_" . $field['name'];
        $values          = [];

        // Fetch main value and ACF metadata key
        $values[$optionKey]       = $this->wpService->getOption($optionKey);
        $values[$acfFieldMetaKey] = $this->wpService->getOption($acfFieldMetaKey);

        // Handle true/false fields (convert to bool)
        if ($field['type'] === "true_false" && is_numeric($values[$optionKey])) {
            $values[$optionKey] = (bool) $values[$optionKey];
        }

        // Handle subfields for repeaters or similar structures
        if (!empty($field['sub_fields']) && is_numeric($values[$optionKey])) {
            $this->wpService->addFilter('acf/pre_format_value', function ($null, $value, $postId, $field, $escape_html) use ($baseKey) {
                if (!in_array($postId, ['options', 'option'])) {
                    return $null;
                }
                if ($field['name'] == $baseKey) {
                    return $value;
                }
                return $null;
            }, 10, 5);

            $values = $this->processSubFields($field, $optionKey, $values);
        }

        return $values;
    }

    /**
     * Process subfields for repeaters or similar structures
     *
     * @param array $field
     * @param string $optionKey
     * @param array $values
     * @return array<string, mixed>
     */
    private function processSubFields(array $field, string $optionKey, array $values): array
    {
        $fieldArray      = [];
        $numberOfEntries = (int)$values[$optionKey];

        foreach ($field['sub_fields'] as $subField) {
            for ($i = 0; $i < $numberOfEntries; $i++) {
                $subFieldKey                       = $optionKey . "_" . $i . "_" . $subField['name'];
                $subFieldValue                     = $this->subFieldValueResolver->resolve($subField, $subFieldKey);
                $fieldArray[$i][$subField['name']] = $subFieldValue;

                $values[$subFieldKey] = $subFieldValue;
            }
        }

        $values[$optionKey] = $fieldArray;

        return $values;
    }

    /**
     * Apply filters to fields
     *
     * @return void
     */
    private function applyFiltersToFields(): void
    {
        foreach ($this->fieldsKeyValueStore as $fieldKey => $fieldValue) {
            $this->wpService->addFilter(
                'pre_option_' . $fieldKey,
                fn() => $fieldValue
            );

            // Collect ACF values for unprefixed keys
            if (!str_starts_with($fieldKey, '_')) {
                $this->acfValueStore[$fieldKey] = $fieldValue;
            }
        }

        // A single lookup instead of one callback per field, as this filter
        // runs every time ACF loads a value.
        if (!empty($this->acfValueStore)) {
            $this->wpService->addFilter('acf/pre_load_value', [$this, 'preLoadValue'], 10, 3);
        }
    }

    /**
     * Short-circuit ACF value loading for fields managed by a common field group.
     *
     * @param mixed $localValue
     * @param mixed $postId
     * @param mixed $field
     * @return mixed
     */
    public function preLoadValue($localValue, $postId, $field)
    {
        $fieldKey = 'options_' . ($field['name'] ?? '');

        return array_key_exists($fieldKey, $this->acfValueStore)
            ? $this->acfValueStore[$fieldKey]
            : $localValue;
    }

    /**
     * Get acf fields for a specific group
     *
     * @param string $groupId
     * @return array
     */
    private function getFieldsForGroup(string $groupId): array
    {
        $fetchFields = $this->acfService->acfGetFields ?? 'acf_get_fields';
        return $fetchFields($groupId) ?: [];
    }
}
