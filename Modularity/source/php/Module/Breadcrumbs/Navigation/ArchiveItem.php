<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\__;
use WpService\Contracts\GetPostTypeArchiveLink;
use WpService\Contracts\GetPostTypeObject;
use WpService\Contracts\IsArchive;

/**
 * Builds the post type archive breadcrumb item for the queried object.
 */
class ArchiveItem
{
    public function __construct(
        private GetPostTypeArchiveLink&GetPostTypeObject&IsArchive&__ $wpService,
        private ArchiveLabelResolver $labelResolver
    ) {
    }

    /**
     * Create the archive item, or null when the queried object has no post type archive.
     *
     * @param mixed $queriedObject The queried object.
     * @param int $pageId The resolved current page id.
     *
     * @return array|null
     */
    public function create(mixed $queriedObject, int $pageId): ?array
    {
        $postType    = $this->resolvePostType($queriedObject);
        $archiveLink = $postType ? $this->wpService->getPostTypeArchiveLink($postType) : false;

        if (!$archiveLink) {
            return null;
        }

        $untitled = $this->wpService->__('Untitled page', 'municipio');

        $label = $this->wpService->isArchive()
            ? $this->labelResolver->resolve($pageId, $queriedObject->label ?? $untitled)
            : ($this->wpService->getPostTypeObject($postType)->label ?? $untitled);

        return [
            'label'   => $label,
            'href'    => $archiveLink,
            'current' => false,
            'icon'    => 'chevron_right',
        ];
    }

    /**
     * Resolve the post type described by the queried object.
     *
     * @param mixed $queriedObject
     *
     * @return string|null
     */
    private function resolvePostType(mixed $queriedObject): ?string
    {
        return match (true) {
            $queriedObject instanceof \WP_Post_Type => $queriedObject->name,
            $queriedObject instanceof \WP_Post      => $queriedObject->post_type,
            default                                 => null,
        };
    }
}
