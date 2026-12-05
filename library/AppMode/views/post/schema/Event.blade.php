{{--
    App mode: an event in the posts list as a list row, for a good overview on a phone.
    Overrides the posts list's post/schema/Event (a card) in app mode only, with the same view callables.
    Small image with the date badge on top (like the card), title (max two lines), place and time.
--}}
@collection(['compact' => true, 'classList' => ['app-event-row']])
    @collection__item([
        'link' => $getSchemaEventPermalink($post),
        'attributeList' => ['data-js-posts-list-item' => true],
    ])
        @slot('before')
            @image([
                'src' => $post->getImage() ?: false,
                'placeholderIcon' => 'event',
                'placeholderIconSize' => 'lg',
                'calculateAspectRatio' => false,
            ])
            @endimage
            @if (!empty($getSchemaEventDateBadgeDate($post)))
                @datebadge(['date' => $getSchemaEventDateBadgeDate($post), 'size' => 'sm'])
                @enddatebadge
            @endif
        @endslot

        @typography(['element' => 'h2', 'variant' => 'h6', 'classList' => ['u-margin__y--0', 'app-event-row__title']])
            {!! $post->getTitle() !!}
        @endtypography

        @if (!empty($getSchemaEventPlaceName($post)))
            @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0', 'app-event-row__meta']])
                {!! $getSchemaEventPlaceName($post) !!}
            @endtypography
        @elseif (!empty($getSchemaEventOnlineAttendanceLabel($post)))
            @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0', 'app-event-row__meta']])
                {{ $getSchemaEventOnlineAttendanceLabel($post) }}
            @endtypography
        @endif

        @if (!empty($getSchemaEventDate($post)))
            @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0', 'app-event-row__meta']])
                {!! $getSchemaEventDate($post) !!}
            @endtypography
        @endif
    @endcollection__item
@endcollection
