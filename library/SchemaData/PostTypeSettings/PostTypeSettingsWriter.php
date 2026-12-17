<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

/**
 * Writes post type settings the way the settings page stores them, for the upgrades that move
 * settings to the settings page of each post type.
 */
class PostTypeSettingsWriter
{
    /**
     * Constructor.
     *
     * @param GetOption&UpdateOption $wpService
     */
    public function __construct(private GetOption&UpdateOption $wpService)
    {
    }

    /**
     * Writes every setting and its field key reference. A setting that is already stored is kept,
     * so an upgrade can run again after a failure.
     *
     * @param array<string, array<string, mixed>> $settings The settings, by post type and field name.
     * @throws \RuntimeException If a setting could not be written.
     */
    public function write(array $settings): void
    {
        foreach ($settings as $postType => $fields) {
            foreach ($fields as $fieldName => $value) {
                $this->writeField((string) $postType, (string) $fieldName, $value);
            }
        }
    }

    /**
     * Writes a setting and its field key reference, unless the setting is already stored.
     *
     * @param string $postType The post type.
     * @param string $fieldName The field name.
     * @param mixed $value The value.
     */
    private function writeField(string $postType, string $fieldName, mixed $value): void
    {
        $fieldKey = PostTypeSettingsFields::FIELD_KEYS[$fieldName] ?? null;
        $name     = PostTypeSettingsFields::getOptionName($postType, $fieldName);

        if (($fieldKey === null && $fieldName !== PostTypeSettingsFields::REST_BASE) || $this->wpService->getOption($name, null) !== null) {
            return;
        }

        if ($fieldKey !== null) {
            $this->writeOption("_{$name}", $fieldKey);
        }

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
        // updateOption() also returns false when the stored value is unchanged. The comparison is
        // loose, since stored values are read back as strings.
        if (
            !$this->wpService->updateOption($name, $value, false)
            && $this->wpService->getOption($name, null) != $value
        ) {
            throw new \RuntimeException("Could not migrate post type setting {$name}.");
        }
    }
}
