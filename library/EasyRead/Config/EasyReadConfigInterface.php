<?php

declare(strict_types=1);

namespace Municipio\EasyRead\Config;

interface EasyReadConfigInterface
{
    public function enabledField(): string;

    public function contentField(): string;

    public function readableQueryParameter(): string;

    /** Whether the posts of a post type have easy reading, as set on the post type's settings page. */
    public function isEnabledForPostType(string $postType): bool;
}
