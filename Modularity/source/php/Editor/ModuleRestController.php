<?php

declare(strict_types=1);

namespace Modularity\Editor;

/** Module posts remain private even when published. */
final class ModuleRestController extends \WP_REST_Posts_Controller
{
    public function check_read_permission($post)
    {
        return current_user_can('edit_post', $post->ID);
    }
}
