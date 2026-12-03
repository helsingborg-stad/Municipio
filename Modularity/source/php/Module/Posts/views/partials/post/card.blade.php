@card([
    'link' => $post->getPermalink(),
    'heading' => $post->getTitle(),
    'context' => ['module.posts.index'],
    'content' => $getExcerpt($post) ?: '',
    'tags' => $getTags($post),
    'date' => $showDate ? [
        'timestamp' => $getPostDateTimestamp($post),
        'format'    => $post->getArchiveDateFormat(),
    ] : false,
    'dateBadge' => \Municipio\Helper\DateFormat::getUnresolvedDateFormat($post) == 'date-badge',
    'classList' => ['u-height--100'],
    'containerAware' => true,
    'hasPlaceholder' => $postViewStates->get($post)->hasPlaceholderImage,
    'image' => $post->getImage() ?? false,
    'icon' => $post->getIcon() ? [
        'icon' => $post->getIcon()->getIcon(),
        'color' => 'white',
    ] : null,
    'iconBackgroundColor' => $post->getIcon() ? $post->getIcon()->getCustomColor() : null,
    'attributeList' => $postViewStates->get($post)->attributeList
])
    @slot('aboveContent')
        @includeWhen(!empty($getReadingTime($post)), 'partials.read-time')
        @includeWhen($getCommentCount($post) !== false, 'partials.comment-count')
    @endslot

    @includeWhen($getFloatingCallToAction($post) !== null, 'partials.floating')
@endcard
