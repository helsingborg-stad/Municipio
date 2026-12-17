<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

interface PageForPostTypeIdsInterface
{
    /**
     * Get page ids mapped as post type containers.
     *
     * @return array<int|string, string> Page id => post type.
     */
    public function get(): array;
}
