<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Closure;
use Municipio\Content\CustomPostType;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;

/**
 * Reads the settings stored in the list of post types on the post types page of the theme.
 *
 * Before: every row of the options_avabile_dynamic_post_types repeater had a name, that the slug of
 * the post type was made from, and all of its settings. After: a row only has the slug. If more than one row gives the same
 * post type, its last row is used, since that is the one that was registered last.
 *
 * Used by the V78 migration, and as a fallback until it has run, since upgrades only
 * run on front end requests while settings are also read in admin, cron and CLI.
 */
class LegacyCustomPostTypeSettings
{
    public const ROWS                = 'options_avabile_dynamic_post_types';
    public const NAME_FIELD          = 'post_type_name'; // Has the slug since the V78 upgrade.
    public const MIGRATED_DB_VERSION = 78;

    private const PLACE_UNDER_PAGES = 'place_under_pages_menu';

    /**
     * Removed setting. A post type was only placed under the pages menu if it was also turned on.
     */
    private const SHOW_IN_NAV_MENUS = 'show_in_nav_menus';

    /**
     * Constructor.
     *
     * @param GetOption&GetOptions $wpService
     * @param Closure(string): string|null $sanitizeTitle Sanitizer, defaults to sanitize_title().
     */
    public function __construct(private GetOption&GetOptions $wpService, private ?Closure $sanitizeTitle = null)
    {
    }

    /**
     * Whether the V78 upgrade has moved the settings.
     */
    public function isMigrated(): bool
    {
        return intval($this->wpService->getOption('municipio_db_version', 0)) >= self::MIGRATED_DB_VERSION;
    }

    /**
     * Gets the legacy settings by post type.
     *
     * @return array<string, array<string, mixed>> Settings by post type, named as on the settings page.
     */
    public function get(): array
    {
        $nbrOfRows = intval($this->wpService->getOption(self::ROWS, 0));

        if ($nbrOfRows <= 0) {
            return [];
        }

        $fieldNames  = [self::NAME_FIELD, self::SHOW_IN_NAV_MENUS, ...PostTypeSettingsFields::THEME_POST_TYPE_FIELDS];
        $optionNames = [];

        for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
            foreach ($fieldNames as $fieldName) {
                $optionNames[] = self::getOptionName($rowIndex, $fieldName);
            }
        }

        $options  = $this->wpService->getOptions($optionNames);
        $settings = [];

        for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
            $name     = $options[self::getOptionName($rowIndex, self::NAME_FIELD)] ?? false;
            $postType = is_string($name) ? CustomPostType::getPostTypeKey($name, $this->sanitizeTitle) : '';

            if ($postType !== '') {
                $settings[$postType] = $this->getRow($rowIndex, $options) + $this->getRestBase($name, $postType, $options[self::getOptionName($rowIndex, 'slug')] ?? '');

                if (trim((string) ($settings[$postType]['display_name'] ?? '')) === '') {
                    $settings[$postType]['display_name'] = $name;
                }
            }
        }

        return $settings;
    }

    /**
     * Gets the slug of the post type of each row that has a name.
     *
     * @return array<string, string> The slugs, by the name of the option that has the name.
     */
    public function getSlugs(): array
    {
        $nbrOfRows = intval($this->wpService->getOption(self::ROWS, 0));
        $slugs     = [];

        for ($rowIndex = 0; $rowIndex < $nbrOfRows; $rowIndex++) {
            $optionName = self::getOptionName($rowIndex, self::NAME_FIELD);
            $name       = $this->wpService->getOption($optionName, '');

            if (is_string($name) && $name !== '') {
                $slugs[$optionName] = CustomPostType::getPostTypeKey($name, $this->sanitizeTitle);
            }
        }

        return $slugs;
    }

    /**
     * Gets the REST base of a post type without a permalink, if it differs from the slug.
     *
     * The slug is shortened, but the REST base was made from the whole name.
     *
     * @return array<string, string> The REST base by field name, or an empty array if it is the slug.
     */
    private function getRestBase(string $name, string $postType, mixed $permalink): array
    {
        $restBase = (string) ($this->sanitizeTitle ?? 'sanitize_title')($name);

        return empty($permalink) && $restBase !== $postType ? [PostTypeSettingsFields::REST_BASE => $restBase] : [];
    }

    /**
     * Gets the name of the option that stores a sub field of a row.
     */
    public static function getOptionName(int $rowIndex, string $fieldName): string
    {
        return self::ROWS . "_{$rowIndex}_{$fieldName}";
    }

    /**
     * Gets the stored settings of a row.
     *
     * @param int $rowIndex The row.
     * @param array<string, mixed> $options The fetched options.
     * @return array<string, mixed> The values by field name.
     */
    private function getRow(int $rowIndex, array $options): array
    {
        $row = [];

        foreach (PostTypeSettingsFields::THEME_POST_TYPE_FIELDS as $fieldName) {
            $value = $options[self::getOptionName($rowIndex, $fieldName)] ?? false;

            // Like get_option(), get_options() gives false for a missing option.
            if ($value !== false) {
                $row[$fieldName] = $value;
            }
        }

        $showInNavMenus = $options[self::getOptionName($rowIndex, self::SHOW_IN_NAV_MENUS)] ?? false;

        if (array_key_exists(self::PLACE_UNDER_PAGES, $row) && $showInNavMenus !== false && empty($showInNavMenus)) {
            $row[self::PLACE_UNDER_PAGES] = '0';
        }

        return $row;
    }
}
