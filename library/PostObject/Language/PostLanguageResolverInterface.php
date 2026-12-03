<?php

declare(strict_types=1);

namespace Municipio\PostObject\Language;

use Municipio\PostObject\PostObjectInterface;

/**
 * Resolves the language of a post's content when it differs from the site language.
 */
interface PostLanguageResolverInterface
{
    /**
     * Resolve the post language.
     *
     * @param PostObjectInterface $postObject
     * @return string|null Lower-cased language code, or null when the post uses the site language.
     */
    public function resolve(PostObjectInterface $postObject): ?string;
}
