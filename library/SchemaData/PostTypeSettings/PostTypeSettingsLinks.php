<?php

declare(strict_types=1);

namespace Municipio\SchemaData\PostTypeSettings;

use Closure;
use Municipio\Content\CustomPostType;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddFilter;
use WpService\Contracts\EscHtml;
use WpService\Contracts\EscUrl;
use WpService\Contracts\GetOption;
use WpService\Contracts\MenuPageUrl;

/**
 * Links each post type in the list on the post types page of the theme to its settings page.
 */
class PostTypeSettingsLinks implements Hookable
{
    public const FIELD_KEY = 'field_6942c1d7e8a30';

    /**
     * Constructor.
     *
     * @param AddFilter&GetOption&MenuPageUrl&EscUrl&EscHtml&__ $wpService
     * @param Closure(string): string|null $sanitizeTitle Sanitizer, defaults to sanitize_title().
     */
    public function __construct(
        private AddFilter&GetOption&MenuPageUrl&EscUrl&EscHtml&__ $wpService,
        private ?Closure $sanitizeTitle = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addHooks(): void
    {
        $this->wpService->addFilter('acf/prepare_field/key=' . self::FIELD_KEY, [$this, 'addLink']);
    }

    /**
     * Adds the link to the settings page of the post type of the row that the field is in.
     *
     * @param array|false $field The field, or false if it is hidden.
     * @return array|false The field.
     */
    public function addLink($field)
    {
        if (!is_array($field)) {
            return $field;
        }

        $url = $this->getUrl((string) ($field['prefix'] ?? ''));

        $field['message'] = $url === ''
            ? $this->wpService->escHtml($this->wpService->__('Save to edit the settings.', 'municipio'))
            : sprintf(
                '<a class="button" href="%s">%s</a>',
                $this->wpService->escUrl($url),
                $this->wpService->escHtml($this->wpService->__('Settings', 'municipio'))
            );

        return $field;
    }

    /**
     * Gets the URL of the settings page of the post type of a row.
     *
     * @param string $prefix The input name prefix of the row, e.g. acf[field_56b347f3ffb6c][row-0].
     * @return string The URL, or an empty string if the row is not saved.
     */
    private function getUrl(string $prefix): string
    {
        if (preg_match('/\[row-(\d+)\]$/', $prefix, $matches) !== 1) {
            return '';
        }

        $name     = $this->wpService->getOption(
            LegacyCustomPostTypeSettings::getOptionName((int) $matches[1], LegacyCustomPostTypeSettings::NAME_FIELD),
            ''
        );
        $postType = is_string($name) ? CustomPostType::getPostTypeKey($name, $this->sanitizeTitle) : '';

        return $postType === ''
            ? ''
            : $this->wpService->menuPageUrl(PostTypeSettingsFields::getMenuSlug($postType), false);
    }
}
