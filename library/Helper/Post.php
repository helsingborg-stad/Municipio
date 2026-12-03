<?php

namespace Municipio\Helper;

use Municipio\Content\FilteredContentRuntimeCache;

use Municipio\Helper\Image;
use WP_Post;
use Municipio\Integrations\Component\ImageResolver;
use ComponentLibrary\Integrations\Image\Image as ImageComponentContract;
use Municipio\Integrations\Component\ImageFocusResolver;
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

    private const LEGACY_DEPRECATED_IN      = '7.103.0';
    private const LEGACY_POST_REPLACEMENT   = 'Municipio\\Helper\\Post::convertWpPostToPostObject()';
    private const LEGACY_FILTER_REPLACEMENT = 'Municipio/DecoratePostObject';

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
     * Appends useful variables for views (Singular).
     *
     * @param object $post WP_Post object
     * @param mixed $data Additional data for post object
     *
     * @return PostObjectInterface $postObject
     * @deprecated 7.103.0 Use Municipio\Helper\Post::convertWpPostToPostObject() and the PostObjectInterface methods.
     */
    public static function preparePostObject(\WP_Post $post, $data = null): PostObjectInterface
    {
        _deprecated_function(__METHOD__, self::LEGACY_DEPRECATED_IN, self::LEGACY_POST_REPLACEMENT);

        return self::prepareLegacyPostObject($post, $data);
    }

    /**
     * Create a post object with the legacy properties of a singular post.
     */
    private static function prepareLegacyPostObject(\WP_Post $post, $data = null): PostObjectInterface
    {
        // Create a unique cache key based on the post ID and serialized data
        $cacheGroup = 'preparePostObject';
        $cacheKey   = md5(serialize(get_object_vars($post)) . '_' . serialize($data));

        if (self::isInCache($cacheGroup, $cacheKey)) {
            return self::getFromCache($cacheGroup, $cacheKey);
        }

        // Perform the original operations
        $post = self::complementLegacyPost(
            $post,
            [
                'excerpt',
                'post_content_filtered',
                'post_title_filtered',
                'permalink',
                'terms',
                'post_language',
                'reading_time',
                'quicklinks',
                'call_to_action_items'
            ],
            $data
        );

        self::$runtimeCache[$cacheGroup][$cacheKey] = self::convertWpPostToPostObject($post);

        return self::$runtimeCache[$cacheGroup][$cacheKey];
    }

     /**
     * Alias for preparePostObject
     *
     * @param object $post WP_Post object
     * @param mixed $data Additional data for post object
     * @deprecated 7.103.0 Use Municipio\Helper\Post::convertWpPostToPostObject() and the PostObjectInterface methods.
     */
    public static function preparePostObjectSingular(\WP_Post $post, $data = null): void
    {
        _deprecated_function(__METHOD__, self::LEGACY_DEPRECATED_IN, self::LEGACY_POST_REPLACEMENT);

        self::prepareLegacyPostObject($post, $data);
    }

    /**
     * Prepare post object before sending to view
     * Appends useful variables for views (Archive).
     *
     * @param   object   $post    WP_Post object
     * @param mixed $data Additional data for post object
     *
     * @return PostObjectInterface $postObject
     * @deprecated 7.103.0 Use Municipio\Helper\Post::convertWpPostToPostObject() and the PostObjectInterface methods.
     */
    public static function preparePostObjectArchive(\WP_Post $post, $data = null): PostObjectInterface
    {
        _deprecated_function(__METHOD__, self::LEGACY_DEPRECATED_IN, self::LEGACY_POST_REPLACEMENT);

        $cacheGroup = 'preparePostObjectArchive';
        $cacheKey   = md5($post->guid . '_' . serialize($data));

        if (self::isInCache($cacheGroup, $cacheKey)) {
            return self::getFromCache($cacheGroup, $cacheKey);
        }

        $post = self::complementLegacyPost(
            $post,
            [
            'excerpt',
            'post_title_filtered',
            'permalink',
            'terms',
            'reading_time',
            'call_to_action_items',
            'term_icon'
            ],
            $data
        );

        self::$runtimeCache[$cacheGroup][$cacheKey] = self::convertWpPostToPostObject($post);

        return self::$runtimeCache[$cacheGroup][$cacheKey];
    }

    /**
     * Alias for preparePostObjectArchive
     *
     * @param string $cacheGroup Cache group
     * @param string $cacheKey Cache key
     * @return bool
     */
    private static function isInCache($cacheGroup, $cacheKey): bool
    {
        if (!isset(self::$runtimeCache[$cacheGroup])) {
            self::$runtimeCache[$cacheGroup] = [];
        }

        return isset(self::$runtimeCache[$cacheGroup][$cacheKey]);
    }

    /**
     * Get post object from cache
     * @param string $cacheGroup Cache group
     * @param string $cacheKey Cache key
     * @return PostObjectInterface
     */
    private static function getFromCache($cacheGroup, $cacheKey): PostObjectInterface
    {
        return self::$runtimeCache[$cacheGroup][$cacheKey];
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

    /**
     * Add post data on post object
     *
     * @param   object   $postObject    The post object
     * @param   array   $appendFields  Data to append on object
     *
     * @return  object   $postObject    The post object, with appended data
     * @deprecated 7.103.0 Use Municipio\Helper\Post::convertWpPostToPostObject() and the PostObjectInterface methods.
     */
    public static function complementObject(\WP_Post $postObject, array $appendFields = [], $data = null): \WP_Post
    {
        _deprecated_function(__METHOD__, self::LEGACY_DEPRECATED_IN, self::LEGACY_POST_REPLACEMENT);

        return self::complementLegacyPost($postObject, $appendFields, $data);
    }

    /**
     * Add the legacy properties to a post.
     */
    private static function complementLegacyPost(\WP_Post $postObject, array $appendFields = [], $data = null): \WP_Post
    {
        $appendFields = apply_filters_deprecated(
            'Municipio/Helper/Post/complementPostObject',
            [$appendFields],
            self::LEGACY_DEPRECATED_IN,
            self::LEGACY_FILTER_REPLACEMENT
        );

        // Check if password is required for the post
        $passwordRequired = post_password_required($postObject);

        //Generate excerpt
        if (!$passwordRequired && in_array('excerpt', $appendFields)) {
            [$excerptContent, $hasExcerpt] = self::getPostExcerpt($postObject);

            $excerptContent = nl2br($excerptContent);

            //Create excerpt if not defined by editor
            $postObject->excerpt =
            $hasExcerpt ? $excerptContent :
            wp_trim_words(
                $excerptContent,
                apply_filters_deprecated('Municipio/Helper/Post/ExcerptLenght', [55], self::LEGACY_DEPRECATED_IN),
                apply_filters_deprecated('Municipio/Helper/Post/MoreTag', ['...'], self::LEGACY_DEPRECATED_IN)
            );

            //Create excerpt if not defined by editor
            $postObject->excerpt_short =
            $hasExcerpt ? $excerptContent :
            wp_trim_words(
                $excerptContent,
                apply_filters_deprecated('Municipio/Helper/Post/ExcerptLenghtShort', [20], self::LEGACY_DEPRECATED_IN),
                apply_filters_deprecated('Municipio/Helper/Post/MoreTag', ['...'], self::LEGACY_DEPRECATED_IN)
            );

            $postObject->excerpt_shorter =
            $hasExcerpt ? $excerptContent :
            wp_trim_words(
                $excerptContent,
                apply_filters_deprecated('Municipio/Helper/Post/ExcerptLenghtShorter', [10], self::LEGACY_DEPRECATED_IN),
                apply_filters_deprecated('Municipio/Helper/Post/MoreTag', ['...'], self::LEGACY_DEPRECATED_IN)
            );

            //No content in post
            if (empty($postObject->excerpt)) {
                $postObject->excerpt = '<span class="undefined-content">' .
                __("Item is missing content", 'municipio') . "</span>";
            }
        }

        //Get filtered content
        if (!$passwordRequired && in_array('post_content_filtered', $appendFields)) {
            $postObject->post_content_filtered = self::filterLegacyContent($postObject);
        }

        //Get permalink
        if (in_array('permalink', $appendFields)) {
            $postObject->permalink = get_permalink($postObject);
        }

        //Get reading time
        if (in_array('reading_time', $appendFields)) {
            $postObject->reading_time = \Municipio\Helper\ReadingTime::getReadingTime(
                $postObject->post_content,
                0,
                true
            );
        }

        //Get filtered post title
        if (in_array('post_title_filtered', $appendFields)) {
            $postObject->post_title_filtered = apply_filters('the_title', $postObject->post_title, $postObject->ID);
        }

        //Set time formats
        $postObject->post_time_formatted      = wp_date(
            \Municipio\Helper\DateFormat::getDateFormat('time'),
            strtotime($postObject->post_date)
        );
        $postObject->post_date_time_formatted = wp_date(
            \Municipio\Helper\DateFormat::getDateFormat('date-time'),
            strtotime($postObject->post_date)
        );
        $postObject->post_date_formatted      = wp_date(
            \Municipio\Helper\DateFormat::getDateFormat('date'),
            strtotime($postObject->post_date)
        );

        //Get post tumbnail image
        $postObject->images                    = [];
        $postObject->images['thumbnail_16:9']  = self::getFeaturedImage($postObject->ID, [400, 225]);
        $postObject->images['thumbnail_4:3']   = self::getFeaturedImage($postObject->ID, [520, 390]);
        $postObject->images['thumbnail_1:1']   = self::getFeaturedImage($postObject->ID, [500, 500]);
        $postObject->images['thumbnail_3:4']   = self::getFeaturedImage($postObject->ID, [240, 320]);
        $postObject->images['featuredImage']   = self::getFeaturedImage($postObject->ID, [1080, false]);
        $postObject->images['thumbnail_12:16'] = $postObject->images['thumbnail_3:4'];

        //Get image contract
        if ($thumbnailId = get_post_thumbnail_id($postObject->ID)) {
            $postObject->imageContract = ImageComponentContract::factory(
                (int) $thumbnailId,
                [1920, false],
                new ImageResolver(),
                new ImageFocusResolver([
                    'id' => $thumbnailId,
                    'ratio' => [1920, false]
                ])
            );
        }

        //Deprecated
        $postObject->thumbnail        = $postObject->images['thumbnail_16:9'];
        $postObject->thumbnail_tall   = $postObject->images['thumbnail_4:3'];
        $postObject->thumbnail_square = $postObject->images['thumbnail_1:1'];
        $postObject->featuredImage    = $postObject->images['featuredImage'];

        //Append post terms
        if (in_array('terms', $appendFields)) {
            $taxonomiesToDisplay       = $data['taxonomiesToDisplay'] ?? null;
            $postObject->terms         = self::getPostTerms($postObject->ID, true, $taxonomiesToDisplay);
            $postObject->termsUnlinked = self::getPostTerms($postObject->ID, false, $taxonomiesToDisplay);
        }

        if (in_array('post_language', $appendFields)) {
            $siteLang = strtolower(get_bloginfo('language') ?? '');
            $postLang = strtolower(get_field('lang', $postObject->ID) ?? $siteLang);
            if ($postLang !== $siteLang && $postLang !== 'auto') {
                $postObject->post_language = $postLang;
            }
        }

        if ($passwordRequired) {
            $postObject->post_content          = get_the_password_form($postObject);
            $postObject->post_content_filtered = get_the_password_form($postObject);
            $postObject->post_excerpt          = get_the_password_form($postObject);
            $postObject->excerpt               = get_the_password_form($postObject);
            $postObject->excerpt_short         = get_the_password_form($postObject);
            $postObject->excerpt_shorter       = get_the_password_form($postObject);
        }

        if (in_array('call_to_action_items', $appendFields)) {
            $postObject->call_to_action_items = apply_filters(
                'Municipio/Helper/Post/CallToActionItems',
                [],
                $postObject
            );
        }

        return apply_filters_deprecated(
            'Municipio/Helper/Post/postObject',
            [$postObject],
            self::LEGACY_DEPRECATED_IN,
            self::LEGACY_FILTER_REPLACEMENT
        );
    }

    /**
     * Get filtered content
     * @param  WP_Post $postObject The post object
     * @return string              The filtered content
     * @deprecated 7.103.0 Use Municipio\PostObject\PostObjectInterface::getContent().
     */
    public static function getFilteredContent(object $postObject): string
    {
        _deprecated_function(__METHOD__, self::LEGACY_DEPRECATED_IN, 'Municipio\\PostObject\\PostObjectInterface::getContent()');

        return self::filterLegacyContent($postObject);
    }

    /**
     * Get the filtered content of a post for the legacy properties.
     */
    private static function filterLegacyContent(object $postObject): string
    {
        /* Caching */
        static $runtimeCache = [];
        $runtimeCacheKey     = 'post_filtered_content_' . md5($postObject->post_content);
        if (isset($runtimeCache[$runtimeCacheKey])) {
            return $runtimeCache[$runtimeCacheKey];
        }
        /* End caching */

        //Parse lead
        $parts = explode("<!--more-->", $postObject->post_content);

        //Replace builtin css classes to our own
        if (is_array($parts) && count($parts) > 1) {
            //Remove the now broken more block
            foreach ($parts as &$part) {
                $part = str_replace('<!-- wp:more -->', '', $part);
                $part = str_replace('<!-- /wp:more -->', '', $part);
            }

            $excerpt = self::removeEmptyPTag(array_shift($parts));
            $excerpt = self::createLeadElement($excerpt);
            $excerpt = self::replaceBuiltinClasses($excerpt);
            $excerpt = self::handleBlocksOrDefaultExcerpt($excerpt);

            $content = self::replaceBuiltinClasses(self::removeEmptyPTag(implode(PHP_EOL, $parts)));
        } else {
            $excerpt = "";
            $content = self::replaceBuiltinClasses(self::removeEmptyPTag($postObject->post_content));
        }

        // Apply the_content (will render blocks). The PostObject API may request
        // the same content later in this request, so share this expensive result.
        $content = FilteredContentRuntimeCache::remember(
            function_exists('get_current_blog_id') ? (int) get_current_blog_id() : 0,
            isset($postObject->ID) ? (int) $postObject->ID : 0,
            $content,
            static fn(string $content): string => apply_filters('the_content', $content)
        );

        // Build post_content_filtered
        $return = $excerpt . $content;

        // Store in runtime cache
        $runtimeCache[$runtimeCacheKey] = $return;

        return $return;
    }

    /*
     * Handle blocks in excerpt or fallback to default excerpt handling.
     * If the excerpt contains blocks, the blocks are rendered and returned.
     * Otherwise, the excerpt is returned after applying the_excerpt filter.
     *
     * @param string $excerpt The post excerpt.
     * @return string The excerpt with blocks rendered or default excerpt handling applied.
     */
    private static function handleBlocksOrDefaultExcerpt(string $excerpt): string
    {
        if (!preg_match('/<!--\s?wp:[a-zA-Z0-9_-]+/', $excerpt)) {
            return apply_filters('the_excerpt', $excerpt);
        }
        return $excerpt;
        return do_blocks($excerpt);
    }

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
    private static function getPostExcerpt($postObject): array
    {
        if ($postObject->post_excerpt) {
            return [strip_shortcodes($postObject->post_excerpt), true];
        }

        if (!empty($postObject->post_content) && strpos($postObject->post_content, '<!--more-->')) {
                $divided = explode('<!--more-->', $postObject->post_content);
                return !empty($divided[0]) ? [$divided[0], true] : [$postObject->post_content, false];
        }

        return [strip_shortcodes($postObject->post_content), false];
    }

    /**
     * Get a list of terms to display on each inlay
     *
     * @param integer $postId           The post identifier
     * @param boolean $includeLink      If a link should be included or not
     * @return array                    A array of terms to display
     */
    protected static function getPostTerms($postId, $includeLink = true, $taxonomies = false)
    {
        if (empty($taxonomies) && !is_array($taxonomies)) {
            $taxonomies = get_theme_mod(
                'archive_' . get_post_type($postId) . '_taxonomies_to_display',
                false
            );
        }

        $termsList = [];
        if (is_array($taxonomies) && !empty($taxonomies)) {
            foreach ($taxonomies as $taxonomy) {
                $terms = wp_get_post_terms($postId, $taxonomy);

                if (!is_wp_error($terms) && !empty($terms)) {
                    foreach ($terms as $term) {
                        $item = [];

                        $item['label']    = $term->name ?? '';
                        $item['slug']     = $term->slug;
                        $item['taxonomy'] = $term->taxonomy;

                        if ($includeLink) {
                            $item['href'] = get_term_link($term->term_id);
                        }

                        $item['color'] = get_field('colour', $taxonomy . '_' . $term->term_id);

                        $termsList[] = $item;
                    }
                }
            }
        }

        return \apply_filters_deprecated('Municipio/Helper/Post/getPostTerms', [$termsList, $postId], self::LEGACY_DEPRECATED_IN);
    }

    /**
     * Add lead class to first excerpt p-tag
     *
     * @param string $lead      The lead string
     * @param string $search    What to search for
     * @param string $replace   What to replace with
     * @return string           The new lead string
     */
    private static function createLeadElement($lead, $search = '<p>', $replace = '<p class="lead">')
    {
        if (str_contains($lead, '<img')) {
            $lead = \Municipio\Content\Images\Images::GetImageNormalizer()->normalizeImages($lead);
        }
        $pos = strpos($lead, $search);

        if ($pos !== false) {
            $lead = substr_replace($lead, $replace, $pos, strlen($search));
        } elseif ($pos === false && $lead === strip_tags($lead)) {
            $lead = $replace . $lead . '</p>';
        }

        return self::removeEmptyPTag($lead);
    }

    /**
     * Remove empty ptags from string
     *
     * @param string $string    A string that may contain empty ptags
     * @return string           A string that not contain empty ptags
     */
    private static function removeEmptyPTag($string)
    {
        return preg_replace("/<p[^>]*>(?:\s|&nbsp;)*<\/p>/", '', $string);
    }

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
