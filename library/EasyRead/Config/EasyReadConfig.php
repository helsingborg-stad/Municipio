<?php

declare(strict_types=1);

namespace Municipio\EasyRead\Config;

use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsFields;
use Municipio\SchemaData\PostTypeSettings\PostTypeSettingsRepositoryInterface;

/**
 * Centralizes the persisted Easy Read keys to protect existing content.
 */
final class EasyReadConfig implements EasyReadConfigInterface
{
    public const ENABLED_FIELD = 'easy_reading_select';
    public const CONTENT_FIELD = 'easy_reading_content';
    public const READABLE_QUERY_PARAMETER = 'readable';

    public function __construct(private PostTypeSettingsRepositoryInterface $postTypeSettings) {}

    public function enabledField(): string
    {
        return self::ENABLED_FIELD;
    }

    public function contentField(): string
    {
        return self::CONTENT_FIELD;
    }

    public function readableQueryParameter(): string
    {
        return self::READABLE_QUERY_PARAMETER;
    }

    public function isEnabledForPostType(string $postType): bool
    {
        return $this->postTypeSettings->isEnabled($postType, PostTypeSettingsFields::EASY_READING);
    }
}
