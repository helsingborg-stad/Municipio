<?php

declare(strict_types=1);

namespace Municipio\PostObject\BackwardsCompatibility;

use WpService\Contracts\ApplyFilters;
use WpService\Contracts\WpTriggerError;

/**
 * Reports legacy property reads as deprecations, once per property and request.
 *
 * Notices are only emitted when WP_DEBUG is enabled (handled by wp_trigger_error)
 * and can be disabled with the NOTICE_FILTER_NAME filter.
 */
class LegacyPropertyAccessReporter implements LegacyPropertyAccessReporterInterface
{
    public const NOTICE_FILTER_NAME = 'Municipio/PostObject/LegacyAccess/notice';

    private const REPLACEMENTS = [
        'id'                  => 'getId()',
        'postTitle'           => 'getTitle()',
        'postTitleFiltered'   => 'getTitle()',
        'postContent'         => 'getContent()',
        'postContentFiltered' => 'getContent()',
        'excerpt'             => 'getExcerpt()',
        'postExcerpt'         => 'getExcerpt()',
        'permalink'           => 'getPermalink()',
        'postType'            => 'getPostType()',
        'commentCount'        => 'getCommentCount()',
        'postDate'            => 'getPublishedTime()',
        'postDateGmt'         => 'getPublishedTime(true)',
        'postModified'        => 'getModifiedTime()',
        'postModifiedGmt'     => 'getModifiedTime(true)',
        'terms'               => 'getTerms()',
        'termIcon'            => 'getIcon()',
        'images'              => 'getImage()',
        'imageContract'       => 'getImage()',
        'thumbnail'           => 'getImage()',
        'featuredImage'       => 'getImage()',
    ];

    private array $reported = [];

    /**
     * Constructor.
     */
    public function __construct(private WpTriggerError&ApplyFilters $wpService)
    {
    }

    /**
     * @inheritDoc
     */
    public function report(string $property): void
    {
        if (isset($this->reported[$property])) {
            return;
        }

        $this->reported[$property] = true;

        if (!$this->wpService->applyFilters(self::NOTICE_FILTER_NAME, true, $property)) {
            return;
        }

        $this->wpService->wpTriggerError(
            'Municipio\PostObject\PostObjectInterface::__get',
            $this->createMessage($property),
            E_USER_DEPRECATED
        );
    }

    /**
     * Create the deprecation message for a property.
     */
    private function createMessage(string $property): string
    {
        $message = sprintf('Reading the legacy property "%s" on a post object is deprecated.', $property);

        if (isset(self::REPLACEMENTS[$property])) {
            return $message . sprintf(' Use %s instead.', self::REPLACEMENTS[$property]);
        }

        return $message . ' There is no replacement on PostObjectInterface yet.';
    }
}
