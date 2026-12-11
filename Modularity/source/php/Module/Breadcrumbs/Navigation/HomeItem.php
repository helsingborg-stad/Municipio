<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use WpService\Contracts\__;
use WpService\Contracts\GetHomeUrl;
use WpService\Contracts\GetOption;
use WpService\Contracts\IsFrontPage;

/**
 * Builds the home breadcrumb item.
 */
class HomeItem
{
    public function __construct(
        private GetOption&GetHomeUrl&IsFrontPage&__ $wpService
    ) {
    }

    /**
     * Append the home item to the breadcrumb items.
     *
     * @param array $items
     *
     * @return array
     */
    public function append(array $items): array
    {
        $items[$this->wpService->getOption('page_on_front')] = [
            'label'   => $this->wpService->__('Home'),
            'href'    => $this->wpService->getHomeUrl(),
            'current' => (bool) $this->wpService->isFrontPage(),
            'icon'    => 'home',
        ];

        return $items;
    }
}
