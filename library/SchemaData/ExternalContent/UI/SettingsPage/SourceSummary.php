<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

use WpService\Contracts\__;

/**
 * Describes one saved external content source on a single line, e.g.
 * "event · typesense · example.com › Event · Never · name does not contain words “x”".
 */
class SourceSummary
{
    /**
     * Constructor.
     *
     * @param array<string, string> $scheduleLabels Schedule display names keyed by schedule name.
     * @param array<string, string> $operatorLabels Rule operator labels keyed by operator.
     */
    public function __construct(
        private array $scheduleLabels,
        private array $operatorLabels,
        private __ $wpService,
    ) {}

    /**
     * Describe a source.
     *
     * @param array $source The source settings keyed by ACF sub field name, with rules keyed the same way.
     */
    public function describe(array $source): string
    {
        $parts = array_filter([
            self::string($source, 'post_type'),
            self::string($source, 'source_type'),
            $this->describeLocation($source),
            $this->scheduleLabels[self::string($source, 'automatic_import_schedule')] ?? $this->wpService->__('Never', 'municipio'),
            $this->describeRules(
                is_array($source['rules'] ?? null) ? $source['rules'] : [],
                self::string($source, 'rules_relation'),
            ),
        ], static fn(string $part) => $part !== '');

        return implode(' · ', $parts);
    }

    /**
     * Describe where the source reads from.
     */
    private function describeLocation(array $source): string
    {
        if (self::string($source, 'source_type') === 'json') {
            return self::string($source, 'source_json_file_path');
        }

        return implode(' › ', array_filter([
            self::string($source, 'source_typesense_host'),
            self::string($source, 'source_typesense_collection'),
        ]));
    }

    /**
     * Describe the filter rules in words.
     */
    private function describeRules(array $rules, string $relation): string
    {
        $descriptions = array_map(fn($rule) => sprintf(
            '%s %s “%s”',
            self::string((array) $rule, 'property_path'),
            $this->operatorLabels[self::string((array) $rule, 'operator')] ?? self::string((array) $rule, 'operator'),
            self::string((array) $rule, 'value'),
        ), array_values($rules));

        if (count($descriptions) === 0) {
            return $this->wpService->__('No filter rules', 'municipio');
        }

        if (count($descriptions) === 1) {
            return $descriptions[0];
        }

        $format = $relation === 'AND'
            // translators: %s: list of filter rules.
            ? $this->wpService->__('All of: %s', 'municipio')
            // translators: %s: list of filter rules.
            : $this->wpService->__('Any of: %s', 'municipio');

        return sprintf($format, implode('; ', $descriptions));
    }

    /**
     * Get a trimmed string value, or an empty string.
     */
    private static function string(array $values, string $key): string
    {
        return is_scalar($values[$key] ?? null) ? trim((string) $values[$key]) : '';
    }
}
