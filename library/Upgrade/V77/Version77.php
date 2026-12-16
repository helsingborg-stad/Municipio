<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V77;

use Municipio\SchemaData\PostTypeSettings\LegacyPostTypeListSettings;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsWriter;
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

        (new PostTypeSettingsWriter($this->wpService))->write($legacySettings->get());

        foreach ($legacySettings->getOptionNames() as $name) {
            $this->wpService->deleteOption($name);
        }
    }
}
