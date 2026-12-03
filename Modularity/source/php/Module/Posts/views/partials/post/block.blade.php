@block([
    'heading' => $getPostTitle($post),
    'content' => $getExcerpt($post),
    'ratio' => $ratio,
    'meta' => $getTags($post),
    'secondaryMeta' => $getReadingTime($post) ?: '',
    'date'          => $showDate ? [
        'timestamp' => $getPostDateTimestamp($post),
        'format'    => $post->getArchiveDateFormat(),
    ] : '',
    'dateBadge' => \Municipio\Helper\DateFormat::getUnresolvedDateFormat($post) == 'date-badge',
    'image' => $post->getImage() ?? false,
    'classList' => ['t-posts-block', ' u-height--100'],
    'context' => ['module.posts.block'],
    'link' => $post->getPermalink(),
    'icon' => $post->getIcon() ? [
        'icon' => $post->getIcon()->getIcon(),
        'color' => 'white',
    ] : false,
    'iconBackgroundColor' => $post->getIcon() ? $post->getIcon()->getCustomColor() : null,
    'attributeList' => $postViewStates->get($post)->attributeList
])
    @includeWhen($getFloatingCallToAction($post) !== null, 'partials.floating')
    @slot('metaArea')
        @includeWhen($getCommentCount($post) !== false, 'partials.comment-count')
    @endslot
@endblock
