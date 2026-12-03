<?php

declare(strict_types=1);

namespace Municipio\PostObject\Language;

use AcfService\Contracts\GetField;
use Municipio\PostObject\PostObjectInterface;
use WpService\Contracts\GetBloginfo;

/**
 * Resolves the post language from the post's "lang" field.
 */
class PostLanguageResolver implements PostLanguageResolverInterface
{
    private const AUTO = 'auto';

    /**
     * Constructor.
     */
    public function __construct(
        private GetBloginfo $wpService,
        private GetField $acfService
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(PostObjectInterface $postObject): ?string
    {
        $postLanguage = $this->acfService->getField('lang', $postObject->getId());

        if (!is_string($postLanguage) || $postLanguage === '') {
            return null;
        }

        $postLanguage = strtolower($postLanguage);
        $siteLanguage = strtolower($this->wpService->getBloginfo('language'));

        return in_array($postLanguage, [$siteLanguage, self::AUTO], true) ? null : $postLanguage;
    }
}
