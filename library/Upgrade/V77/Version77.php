<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V77;

use Municipio\SchemaData\PostTypeSettings\LegacyPostTypeListSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\Upgrade\VersionInterface;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

/**
 * Moves the date and easy reading settings to the settings of each post type.
 *
 * Before: "Content > Timestamp" had a list of the post types that show their date published
 * and one of those that show their date updated, and "Settings > Easy reading" a list of the
 * post types that have easy reading.
 * After: each of these is an on/off setting on the settings page of each post type, stored
 * as an option named mun_post_type_{post type}_{field name}.
 */
class Version77 implements VersionInterface
{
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
     *
     * Every setting is written before any legacy option is deleted, and a setting that
     * is already stored is kept, which makes the migration safe to run again after a failure.
     */
    public function upgradeToVersion(): void
    {
        $legacySettings = new LegacyPostTypeListSettings($this->wpService);

        foreach ($legacySettings->get() as $postType => $fields) {
            foreach ($fields as $fieldName => $value) {
                $this->migrateField((string) $postType, $fieldName, $value);
            }
        }

        foreach ($legacySettings->getOptionNames() as $name) {
            $this->wpService->deleteOption($name);
        }
    }

    /**
     * Writes a setting and its field key reference, unless the setting is already stored.
     *
     * @param string $postType The post type.
     * @param string $fieldName The field name.
     * @param mixed $value The value.
     */
    private function migrateField(string $postType, string $fieldName, mixed $value): void
    {
        $fieldKey = PostTypeSettingsFields::FIELD_KEYS[$fieldName] ?? null;
        $name     = PostTypeSettingsFields::getOptionName($postType, $fieldName);

        if ($fieldKey === null || $this->wpService->getOption($name, null) !== null) {
            return;
        }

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
            throw new \RuntimeException("Could not migrate post type setting {$name}.");
        }
    }
}
