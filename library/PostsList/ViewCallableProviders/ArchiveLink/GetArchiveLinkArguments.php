<?php

namespace Municipio\PostsList\ViewCallableProviders\ArchiveLink;

use Municipio\PostsList\Config\GetPostsConfig\GetPostsConfigInterface;
use Municipio\PostsList\ViewCallableProviders\ViewCallableProviderInterface;
use WpService\Contracts\__;
use WpService\Contracts\GetPostTypeArchiveLink;
use WpService\Contracts\GetPostTypeObject;

/**
 * Provides arguments for the posts list archive link
 */
class GetArchiveLinkArguments implements ViewCallableProviderInterface
{
    /**
     * Constructor
     */
    public function __construct(
        private GetPostsConfigInterface $getPostsConfig,
        private __&GetPostTypeArchiveLink&GetPostTypeObject $wpService,
    ) {
    }

    /**
     * Get callable
     */
    public function getCallable(): callable
    {
        return fn(): array => $this->getArguments();
    }

    /**
     * Get archive link arguments
     *
     * @return array{text?: string, href?: string}
     */
    private function getArguments(): array
    {
        if (!$this->getPostsConfig->archiveLinkEnabled()) {
            return [];
        }

        $postTypes = $this->getPostsConfig->getPostTypes();
        $postType = $postTypes[array_key_first($postTypes)] ?? '';
        if (!is_string($postType) || $postType === '') {
            return [];
        }

        $url = $this->wpService->getPostTypeArchiveLink($postType);
        if (!is_string($url) || $url === '') {
            return [];
        }

        return [
            'text' => $this->getLabel($postType),
            'href' => $url,
        ];
    }

    /**
     * Visible label for the archive link.
     *
     * The post type name is already translated by its own text domain.
     * Swedish uses "%ssarkivet" so "Evenemang" becomes "Evenemangsarkivet".
     */
    private function getLabel(string $postType): string
    {
        $postTypeObject = $this->wpService->getPostTypeObject($postType);
        $name = '';
        if (is_object($postTypeObject) && isset($postTypeObject->labels->name)) {
            $name = trim((string) $postTypeObject->labels->name);
        }

        if ($name === '') {
            return $this->wpService->__('Archive', 'municipio');
        }

        return sprintf(
            /* translators: %s: post type name. In Swedish, use "%ssarkivet" so "Evenemang" becomes "Evenemangsarkivet". */
            $this->wpService->__('%s archive', 'municipio'),
            $name
        );
    }
}
