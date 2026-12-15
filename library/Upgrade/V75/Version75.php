<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V75;

use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

/**
 * Moves the flat external content filter rules into filter rule groups.
 *
 * Before: each source had a list of rules and one relation (AND/OR) for all of them.
 * After: each source has groups of rules. Rules within a group are combined with AND
 * and groups are combined with OR. The migrated groups filter exactly as before:
 * an AND relation becomes one group with every rule, and an OR relation becomes one
 * group per rule.
 */
class Version75 implements VersionInterface
{
    private const SOURCES          = 'options_external_content_sources';
    private const RULE_SUB_FIELDS  = ['property_path', 'operator', 'value'];
    private const GROUPS_FIELD_KEY = 'field_6940a1c2e3f41';
    private const RULES_FIELD_KEY  = 'field_6940a1c2e3f42';
    private const RULE_FIELD_KEYS  = [
        'property_path' => 'field_6940a1c2e3f43',
        'operator'      => 'field_6940a1c2e3f44',
        'value'         => 'field_6940a1c2e3f45',
    ];

    /**
     * Constructor.
     *
     * @param GetOption&UpdateOption&DeleteOption $wpService
     */
    public function __construct(private GetOption&UpdateOption&DeleteOption $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function upgradeToVersion(): void
    {
        $nbrOfSources = intval($this->wpService->getOption(self::SOURCES, 0));

        for ($sourceIndex = 0; $sourceIndex < $nbrOfSources; $sourceIndex++) {
            $this->migrateSource(self::SOURCES . "_{$sourceIndex}");
        }
    }

    /**
     * Migrates the filter rules of one source.
     *
     * The group count is written last, so a source that has it has been fully
     * migrated. Such a source only has its legacy options removed, which makes the
     * migration safe to run again after a failure.
     *
     * @param string $prefix The option name prefix of the source row.
     */
    private function migrateSource(string $prefix): void
    {
        $nbrOfLegacyRules = intval($this->wpService->getOption("{$prefix}_rules", 0));

        if ($this->wpService->getOption("{$prefix}_filter_groups", false) === false && $nbrOfLegacyRules > 0) {
            $rules    = $this->getLegacyRules($prefix, $nbrOfLegacyRules);
            $relation = $this->wpService->getOption("{$prefix}_rules_relation", 'OR');
            $groups   = $relation === 'AND' ? [$rules] : array_map(static fn(array $rule) => [$rule], $rules);

            $this->writeGroups($prefix, $groups);
        }

        $this->deleteLegacyOptions($prefix, $nbrOfLegacyRules);
    }

    /**
     * Reads the legacy rules of a source.
     *
     * @param string $prefix The option name prefix of the source row.
     * @param int $nbrOfRules The number of legacy rules.
     * @return array<array<string, mixed>> The rules, keyed by sub field name.
     */
    private function getLegacyRules(string $prefix, int $nbrOfRules): array
    {
        $rules = [];

        for ($ruleIndex = 0; $ruleIndex < $nbrOfRules; $ruleIndex++) {
            $rule = [];
            foreach (self::RULE_SUB_FIELDS as $subField) {
                $value = $this->wpService->getOption("{$prefix}_rules_{$ruleIndex}_{$subField}", false);
                if ($value !== false) {
                    $rule[$subField] = $value;
                }
            }
            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * Writes filter groups, with the ACF field key references ACF uses to load them.
     *
     * @param string $prefix The option name prefix of the source row.
     * @param array<array<array<string, mixed>>> $groups The groups, each a list of rules.
     */
    private function writeGroups(string $prefix, array $groups): void
    {
        foreach ($groups as $groupIndex => $rules) {
            $groupPrefix = "{$prefix}_filter_groups_{$groupIndex}";

            foreach ($rules as $ruleIndex => $rule) {
                foreach ($rule as $subField => $value) {
                    $this->writeField("{$groupPrefix}_rules_{$ruleIndex}_{$subField}", $value, self::RULE_FIELD_KEYS[$subField]);
                }
            }

            $this->writeField("{$groupPrefix}_rules", count($rules), self::RULES_FIELD_KEY);
        }

        $this->writeField("{$prefix}_filter_groups", count($groups), self::GROUPS_FIELD_KEY);
    }

    /**
     * Writes an ACF option value and its field key reference.
     *
     * @param string $name The option name.
     * @param mixed $value The value.
     * @param string $fieldKey The ACF field key.
     * @throws \RuntimeException If an option could not be written.
     */
    private function writeField(string $name, mixed $value, string $fieldKey): void
    {
        $this->writeOption("_{$name}", $fieldKey);
        $this->writeOption($name, $value);
    }

    /**
     * Writes an option, the same way ACF does (not autoloaded).
     *
     * @param string $name The option name.
     * @param mixed $value The value.
     * @throws \RuntimeException If the option could not be written.
     */
    private function writeOption(string $name, mixed $value): void
    {
        // updateOption() also returns false when the stored value is unchanged.
        if (
            !$this->wpService->updateOption($name, $value, false)
            && (string) $this->wpService->getOption($name, null) !== (string) $value
        ) {
            throw new \RuntimeException("Could not migrate external content filter option {$name}.");
        }
    }

    /**
     * Deletes the legacy rule options of a source and their ACF field key references.
     *
     * @param string $prefix The option name prefix of the source row.
     * @param int $nbrOfRules The number of legacy rules.
     */
    private function deleteLegacyOptions(string $prefix, int $nbrOfRules): void
    {
        $names = ["{$prefix}_rules", "{$prefix}_rules_relation"];

        for ($ruleIndex = 0; $ruleIndex < $nbrOfRules; $ruleIndex++) {
            foreach (self::RULE_SUB_FIELDS as $subField) {
                $names[] = "{$prefix}_rules_{$ruleIndex}_{$subField}";
            }
        }

        foreach ($names as $name) {
            $this->wpService->deleteOption($name);
            $this->wpService->deleteOption("_{$name}");
        }
    }
}
