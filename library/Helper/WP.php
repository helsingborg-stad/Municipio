<?php

namespace Municipio\Helper;

/**
 * Class WP
 */
class WP
{
    /**
     * Retrieves post data given a post ID or post object.
     *
     * @param int|WP_Post|null $post Optional. Post ID or post object. `null`, `false`, `0` and other PHP falsey values
     * return the current global post inside the loop. A numerically valid post ID that
     * points to a non-existent post returns `null`. Defaults to global $post.
     * @param string $output Optional. The required return type. One of OBJECT, ARRAY_A, or ARRAY_N, which
     * correspond to a WP_Post object, an associative array, or a numeric array,
     * respectively. Default OBJECT.
     * @param string $filter Optional. Type of filter to apply. Accepts 'raw', 'edit', 'db',
     * or 'display'. Default 'raw'.
     * @return WP_Post|array|null Type corresponding to $output on success or null on failure.
     * When $output is OBJECT, a `WP_Post` instance is returned.
     */
    public static function getPost($post = null, $output = OBJECT, $filter = 'raw')
    {
        return get_post($post, $output, $filter);
    }

    /**
     * Get the title of a post.
     *
     * @param int|WP_Post|null $post Optional. Post ID or post object. Defaults to global $post.
     * @return string The title of the post.
     */
    public static function getTheTitle($post = 0)
    {
        return get_the_title($post);
    }

    /**
     * Get the permalink of a post.
     *
     * @param int|WP_Post|null $post Optional. Post ID or post object. Defaults to global $post.
     * @param bool $leavename Optional. Whether to keep the post name in the permalink. Defaults to false.
     * @return string The permalink of the post.
     */
    public static function getPermalink($post = 0, $leavename = false)
    {
        if (get_post_status($post) !== 'publish') {
            return null;
        }

        return get_permalink($post, $leavename);
    }

    /**
     * Determine if the current request is an archive.
     *
     * @return bool
     */
    public static function isArchive(): bool
    {
        return is_archive();
    }
}
