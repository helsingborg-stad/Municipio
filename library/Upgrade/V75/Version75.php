<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V75;

use Municipio\SchemaData\ExternalContent\Config\LegacyFilterRules;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

/**
 * Moves the flat external content filter rules into filter rule groups.
 *
 * Before: each source had a list of rules and one relation (AND/OR) for all of them.
 * After: each source has groups of rules. Rules within a group are combined with OR
 * and groups are combined with AND. The migrated groups filter exactly as before:
 * an OR relation becomes one group with every rule, and an AND relation becomes one
 * group per rule.
 */
class Version75 implements VersionInterface
{
    private const SOURCES = 'options_external_content_sources';
    private const FILTERS_FIELD_KEY = 'field_6940a1c2e3f60';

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
     * All groups are written as one option, so a source that has it has been fully
     * migrated. Such a source only has its legacy options removed, which makes the
     * migration safe to run again after a failure.
     *
     * @param string $prefix The option name prefix of the source row.
     */
    private function migrateSource(string $prefix): void
    {
        $legacyFilterRules = new LegacyFilterRules($this->wpService);
        $groups            = $legacyFilterRules->getFilterGroups($prefix);

        if ($groups !== null && $this->wpService->getOption("{$prefix}_filters", false) === false) {
            $this->writeField("{$prefix}_filters", $groups, self::FILTERS_FIELD_KEY);
        }

        foreach ($legacyFilterRules->getOptionNames($prefix) as $name) {
            $this->wpService->deleteOption($name);
            $this->wpService->deleteOption("_{$name}");
        }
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
            && $this->wpService->getOption($name, null) != $value
        ) {
            throw new \RuntimeException("Could not migrate external content filter option {$name}.");
        }
    }
}
