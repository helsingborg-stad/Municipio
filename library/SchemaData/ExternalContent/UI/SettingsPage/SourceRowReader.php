<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

/**
 * Reads rows of the sources repeater, which ACF keys by field key, as arrays
 * keyed by field name.
 */
class SourceRowReader
{
    /** @var array<string, array> */
    private array $subFields;

    /** @var array<string, array> */
    private array $ruleFields;

    /**
     * Constructor.
     *
     * @param array $field The sources repeater field.
     */
    public function __construct(array $field)
    {
        $this->subFields  = self::subFieldsByKey($field);
        $this->ruleFields = self::subFieldsByKey($this->subFields[SourceSummaryField::RULES_FIELD_KEY] ?? []);
    }

    /**
     * Get the rule operator labels keyed by operator.
     *
     * @return array<string, string>
     */
    public function getOperatorLabels(): array
    {
        return $this->ruleFields[SourceSummaryField::OPERATOR_FIELD_KEY]['choices'] ?? [];
    }

    /**
     * Read a source row, including its rules, keyed by field name.
     */
    public function read(array $row): array
    {
        $rules  = $row[SourceSummaryField::RULES_FIELD_KEY] ?? [];
        $source = self::withNames($row, $this->subFields);

        $source['rules'] = array_map(fn($rule) => self::withNames((array) $rule, $this->ruleFields), is_array($rules) ? $rules : []);

        return $source;
    }

    /**
     * Get the sub fields of a field keyed by field key.
     *
     * @return array<string, array>
     */
    private static function subFieldsByKey(array $field): array
    {
        return array_column(is_array($field['sub_fields'] ?? null) ? $field['sub_fields'] : [], null, 'key');
    }

    /**
     * Re-key a row from field keys to field names.
     *
     * @param array<string, array> $subFields Sub fields keyed by field key.
     */
    private static function withNames(array $row, array $subFields): array
    {
        $names = array_map(static fn(array $subField) => $subField['name'] ?? '', $subFields);
        $row   = array_intersect_key($row, $names);

        return array_combine(array_map(static fn($key) => $names[$key], array_keys($row)), $row);
    }
}
