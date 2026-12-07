@segment([
    'layout' => 'card',
    'title' => $post->getTitle(),
    'context' => ['module.posts.segment'],
    'tags' => $getTags($post),
    'image' => $post->getImage() ?? false,
    'date'  => $showDate ? [
        'timestamp' => $getPostDateTimestamp($post),
        'format'    => $post->getArchiveDateFormat(),
    ] : false,
    'content' => $getExcerpt($post),
    'buttons' => [['text' => $lang['readMore'], 'href' => $post->getPermalink(), 'color' => 'primary']],
    'containerAware' => true,
    'reverseColumns' => !empty($imagePosition),
    'icon' => $post->getIcon() ? [
        'icon' => $post->getIcon()->getIcon(),
        'color' => 'white',
    ] : false,
    'iconBackgroundColor' => $post->getIcon() ? $post->getIcon()->getCustomColor() : null,
    'hasPlaceholder' => $postViewStates->get($post)->hasPlaceholderImage,
    'classList' => array_merge($classList ?? []),
    'attributeList' => $postViewStates->get($post)->attributeList
])
    @includeWhen($getFloatingCallToAction($post) !== null, 'partials.floating')

    @slot('aboveContent')
        @includeWhen(!empty($getReadingTime($post)), 'partials.read-time')
        @includeWhen($getCommentCount($post) !== false, 'partials.comment-count')
    @endslot
@endsegment
