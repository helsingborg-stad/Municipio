@newsItem([
    'heading'             => $post->getTitle(),
    'content'             => $getExcerpt($post),
    'image'               => $post->getImage(),
    'date'                => $showDate ? [
        'timestamp' => $getPostDateTimestamp($post),
        'format'    => $post->getArchiveDateFormat(),
    ] : null,
    'readTime'            => $getReadingTime($post),
    'link'                => $post->getPermalink(),
    'context'             => ['module.posts.news-item'],
    'hasPlaceholderImage' => $standing ? false : $postViewStates->get($post)->hasPlaceholderImage,
    'classList' => $postViewStates->get($post)->classList,
    'standing' => $standing,
    'attributeList' => $postViewStates->get($post)->attributeList,
])
    @slot('headerLeftArea')
        @if (!empty($getOriginalBlogName($post)))
            @typography([
                'element' => 'span',
                'variant' => 'bold',
                'classList' => ['u-margin__y--0', 'u-padding__right--1'],
            ])
                {{ $getOriginalBlogName($post) }}
            @endtypography
        @endif
        @php($tags = $getTags($post))
        @if($tags)
            @tags([
                'compress' => 4, 
                'tags' => $tags, 
                'format' => false,
            ])
            @endtags
        @endif
    @endslot

    @slot('headerRightArea')
        @includeWhen($post->getCommentCount() > 0, 'partials.comment-count')
    @endslot
@endnewsItem
