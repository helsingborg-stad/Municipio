<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

/**
 * Post type settings held in memory, for tests.
 */
class FakePostTypeSettingsRepository extends AbstractPostTypeSettingsRepository
{
    /**
     * Constructor.
     *
     * @param array<string, array<string, mixed>> $settings Settings by post type, named as on the settings page.
     */
    public function __construct(private array $settings = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->settings;
    }
}
