<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Config;

use Municipio\SchemaData\ExternalContent\Acf\FilterRulesValue;
use WpService\Contracts\GetOption;

/**
 * Reads the filter rules stored in the format used before filter rule groups.
 *
 * Before: each source had a list of rules and one relation (AND/OR) for all of them.
 * The rules are returned as groups that filter exactly as before: an OR relation
 * becomes one group with every rule (rules in a group are combined with OR), and an
 * AND relation becomes one group per rule (groups are combined with AND).
 *
 * Used by the V75 migration, and as a fallback until it has run, since upgrades only
 * run on front end requests while sources are also read in admin, cron and CLI.
 */
class LegacyFilterRules
{
    private const RULE_SUB_FIELDS = ['property_path', 'operator', 'value'];

    /**
     * Constructor.
     *
     * @param GetOption $wpService
     */
    public function __construct(private GetOption $wpService)
    {
    }

    /**
     * Gets the legacy rules of a source as filter rule groups.
     *
     * @param string $prefix The option name prefix of the source row,
     *                       e.g. options_external_content_sources_0.
     * @return array<array<array{property_path: string, operator: string, value: string}>>|null
     *         The groups, or null if the source has no legacy rules.
     */
    public function getFilterGroups(string $prefix): ?array
    {
        $nbrOfRules = $this->getNumberOfRules($prefix);

        if ($nbrOfRules === 0) {
            return null;
        }

        $rules    = $this->getRules($prefix, $nbrOfRules);
        $relation = $this->wpService->getOption("{$prefix}_rules_relation", 'OR');

        return FilterRulesValue::normalize(
            $relation === 'AND' ? array_map(static fn(array $rule) => [$rule], $rules) : [$rules]
        );
    }

    /**
     * Gets the names of all legacy rule options of a source, without ACF field key references.
     *
     * @param string $prefix The option name prefix of the source row.
     * @return string[] The option names.
     */
    public function getOptionNames(string $prefix): array
    {
        $names      = ["{$prefix}_rules", "{$prefix}_rules_relation"];
        $nbrOfRules = $this->getNumberOfRules($prefix);

        for ($ruleIndex = 0; $ruleIndex < $nbrOfRules; $ruleIndex++) {
            foreach (self::RULE_SUB_FIELDS as $subField) {
                $names[] = "{$prefix}_rules_{$ruleIndex}_{$subField}";
            }
        }

        return $names;
    }

    /**
     * Gets the number of legacy rules of a source.
     *
     * @param string $prefix The option name prefix of the source row.
     * @return int The number of rules.
     */
    private function getNumberOfRules(string $prefix): int
    {
        return intval($this->wpService->getOption("{$prefix}_rules", 0));
    }

    /**
     * Reads the legacy rules of a source.
     *
     * @param string $prefix The option name prefix of the source row.
     * @param int $nbrOfRules The number of legacy rules.
     * @return array<array<string, mixed>> The rules, keyed by sub field name.
     */
    private function getRules(string $prefix, int $nbrOfRules): array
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
}
