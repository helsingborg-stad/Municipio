<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\TemplateController;

use Modularity\Module\Posts\Helper\DomainChecker;
use Municipio\PostObject\PostObjectInterface;

/**
 * Class ListTemplate
 * @package Modularity\Module\Posts\TemplateController
 */
class ListTemplate extends AbstractController
{
    protected $args;
    protected DomainChecker $domainChecker;

    public $data = [];

    /**
     * ListTemplate constructor.
     * @param \Modularity\Module\Posts\Posts $module Instance of the Posts module.
     * @param array $args Arguments passed to the template controller
     * @param array $data Data to be used in the template
     * @param object $fields Object containing ACF fields
     */
    public function __construct(\Modularity\Module\Posts\Posts $module)
    {
        $this->args = $module->args;
        $this->data = $module->data;
        $this->domainChecker = $module->domainChecker;
        $this->fields = $module->fields;
        $this->module = $module;
        $this->data['posts'] = $this->prepareList([
            'posts_data_source' => $this->data['posts_data_source'] ?? '',
            'archive_link' => $this->data['archiveLink'] ?? '',
            'archive_link_url' => $this->data['archiveLinkUrl'] ?? '',
            'filters' => $this->data['filters'] ?? '',
        ]);
        $this->data['postViewStates'] = $this->getPostViewStates();
        $this->data['getListIcon'] = $this->getListIcon(...);
    }

    /**
     * Get the icon of a post in the list: its term icon when the module is set to use it, otherwise an arrow.
     */
    public function getListIcon(PostObjectInterface $post): array|string
    {
        if (!boolval($this->data['meta']['use_term_icon_as_icon_in_list'] ?? false)) {
            return 'arrow_forward';
        }

        return $post->getIcon()?->toArray() ?: 'arrow_forward';
    }

    /**
     * @param array $posts array of posts
     * @param array $postData array of data settings
     * @return array
     */
    public function prepareList(array $postData)
    {
        if (empty($this->data['posts']) || !is_array($this->data['posts'])) {
            return [];
        }

        return $this->preparePosts($this->module);
    }
}
