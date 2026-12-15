<?php

declare(strict_types=1);

namespace Modularity\Module\PostsList;

class PostsList extends \Modularity\Module
{
    public $slug = 'posts-list';
    public $cacheTtl = 0;

    public function init()
    {
        $this->nameSingular = __('Posts List', 'municipio');
        $this->namePlural = __('Posts Lists', 'municipio');
        $this->description = __('Display a list of posts with filters and pagination.', 'municipio');
    }
}
