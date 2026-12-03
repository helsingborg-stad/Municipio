<?php

namespace Municipio\Helper;

use Municipio\Helper\Image;
use WP_Post;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostObject\Factory\PostObjectFromWpPostFactoryInterface;

/**
 * Class Post
 * @package Municipio\Helper
 */
class Post
{
    //Stores cache in runtime
    public static $runtimeCache = [];
    private static PostObjectFromWpPostFactoryInterface $postObjectFromWpPostFactory;

    /**
     * Set dependencies
     */
    public static function setDependencies(
        PostObjectFromWpPostFactoryInterface $postObjectFromWpPostFactory
    ) {
        self::$postObjectFromWpPostFactory = $postObjectFromWpPostFactory;
    }

    /**
     * Prepare post object before sending to view
     *
     * @param WP_Post $post WP_Post object
     * @return PostObjectInterface
     */
    public static function convertWpPostToPostObject(WP_Post $post): PostObjectInterface
    {
        return self::$postObjectFromWpPostFactory->create($post);
    }

    /*
     * Handle blocks in excerpt or fallback to default excerpt handling.
     * If the excerpt contains blocks, the blocks are rendered and returned.
     * Otherwise, the excerpt is returned after applying the_excerpt filter.
     *
     * @param string $excerpt The post excerpt.
     * @return string The excerpt with blocks rendered or default excerpt handling applied.
     */
    /*
    * Get the post excerpt .
    *
    * if the post has a manual excerpt, it is returned after stripping shortcodes .
    * if no manual excerpt is set, and the post content contains < !--more-- > ,
    * the content is divided at the < !--more-- > tag, and the first part is returned .
    * if neither manual excerpt nor < !--more-- > tag is present, the entire post content
    * is returned after stripping shortcodes .
    *
    * @param object $postObject The WP_Post object .
    * @return array[string, bool] .
    */
    /**
     * Get the post featured image
     *
     * @param integer $postId               Post ID
     * @param string|array $size            Since as a string (full) or an array [400, 400]
     *
     * @return array|false $featuredImage  The post thumbnail image, with alt and title
     */
    public static function getFeaturedImage($postId, $size = 'full')
    {
        $thumbnailId   = get_post_thumbnail_id($postId);
        $featuredImage = !empty($thumbnailId) ? Image::getImageAttachmentData($thumbnailId, $size) : false;


        return \apply_filters('Municipio/Helper/Post/FeaturedImage', $featuredImage);
    }

    /**
     * Lists all meta-keys existing for the given posttype
     *
     * Attention: Since this method is using the database to get the
     * metadata keys there need to be posts in the posttype to get results
     *
     * @param  string $posttype The posttype
     * @return array            Meta keys as array
     */
    public static function getPosttypeMetaKeys(string $postType)
    {
        if (!isset(self::$runtimeCache['getPostTypeMetaKeys'])) {
            self::$runtimeCache['getPostTypeMetaKeys'] = [];
        }

        if (isset(self::$runtimeCache['getPostTypeMetaKeys'][$postType])) {
            return self::$runtimeCache['getPostTypeMetaKeys'][$postType];
        }

        global $wpdb;
        $metaKeys = $wpdb->get_col($wpdb->prepare("
            SELECT DISTINCT {$wpdb->postmeta}.meta_key
            FROM {$wpdb->postmeta}
            LEFT JOIN {$wpdb->posts} ON {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID
            WHERE
            {$wpdb->posts}.post_type = %s
            LIMIT 50
        ", $postType));

        // Filter response, faster than making a more advanced query
        $metaKeys = array_filter($metaKeys, static function ($value) {
            if (str_starts_with($value, '_') ) {
                return false;
            }
            return true;
        });

        return self::$runtimeCache['getPostTypeMetaKeys'][$postType] = $metaKeys;
    }

    /**
     * Lists all meta-keys existing for the given post
     *
     * @param  string $postId   The post id
     * @return array            Meta keys as array
     */
    public static function getPostMetaKeys($postId)
    {
        global $wpdb;
        $metaKeys = $wpdb->get_results("
            SELECT DISTINCT {$wpdb->postmeta}.meta_key
            FROM {$wpdb->postmeta}
            WHERE
                {$wpdb->postmeta}.post_id = {$postId}
                AND NOT LEFT({$wpdb->postmeta}.meta_key, 1) = '_'
        ");

        return $metaKeys;
    }

    /**
     * Replace built-in WordPress and theme-specific classes in the provided content.
     *
     * Replaces various built-in WordPress classes and theme-specific classes in the content
     * with corresponding updated classes. This method is useful for standardizing and customizing
     * the appearance of elements in the content.
     *
     * @param string $content The content to replace classes in.
     * @return string The content with replaced classes.
     */
    public static function replaceBuiltinClasses($content)
    {
        return str_replace(
            [
                'wp-caption',
                'c-image-text',
                'wp-image-',
                'alignleft',
                'alignright',
                'alignnone',
                'aligncenter',

                //Old inline transition button
                'btn-theme-first',
                'btn-theme-second',
                'btn-theme-third',
                'btn-theme-fourth',
                'btn-theme-fifth',

                //Gutenberg block image
                'wp-block-image',
                'wp-element-caption',
                '<figcaption>'
            ],
            [
                'c-image',
                'c-image__caption',
                'c-image__image wp-image-',
                'u-margin__y--2 u-width--100@xs u-margin__right--auto',
                'u-margin__y--2 u-width--100@xs u-margin__left--auto',
                '',
                'u-margin__y--2 u-margin__x--auto u-text-align--center',

                //Old inline transition button
                'c-button c-button__filled c-button__filled--primary c-button--md',
                'c-button c-button__filled c-button__filled--secondary c-button--md',
                'c-button c-button__filled c-button__filled--secondary c-button--md',
                'c-button c-button__filled c-button__filled--secondary c-button--md',
                'c-button c-button__filled c-button__filled--secondary c-button--md',

                //Gutenberg block image
                'c-image',
                'c-image__caption',
                '<figcaption class="c-image__caption">'
            ],
            $content
        );
    }
}
