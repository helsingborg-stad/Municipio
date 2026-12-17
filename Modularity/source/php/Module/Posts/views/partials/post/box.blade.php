@box([
    'heading' => $getPostTitle($post),
    'content' => $getExcerpt($post),
    'link' => $post->getPermalink(),
    'meta' => $getTags($post),
    'date' => $showDate ? [
        'timestamp' => $getPostDateTimestamp($post),
        'format'    => $post->getArchiveDateFormat(),
    ] : null,
    'dateBadge' => \Municipio\Helper\DateFormat::getUnresolvedDateFormat($post) == 'date-badge',
    'ratio' => $ratio,
    'image' => $post->getImage(),
    'attributeList' => $postViewStates->get($post)->attributeList
])
    @slot('metaArea')
        @includeWhen(!empty($getReadingTime($post)), 'partials.read-time')
        @includeWhen($getCommentCount($post) !== false, 'partials.comment-count')
    @endslot
@endbox
