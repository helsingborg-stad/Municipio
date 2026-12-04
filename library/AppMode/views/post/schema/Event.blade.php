{{--
    App mode: an event in the posts list as a list row, for a good overview on a phone.
    Overrides the posts list's post/schema/Event (a card) in app mode only, with the same view callables.
--}}
@collection(['compact' => true])
@collection__item([
    'link' => $getSchemaEventPermalink($post),
    'attributeList' => ['data-js-posts-list-item' => true],
])
    @if (!empty($getSchemaEventDateBadgeDate($post)))
        @slot('before')
            @datebadge(['date' => $getSchemaEventDateBadgeDate($post), 'size' => 'sm'])
            @enddatebadge
        @endslot
    @endif

    @typography(['element' => 'h2', 'variant' => 'h6', 'classList' => ['u-margin__y--0']])
        {!! $post->getTitle() !!}
    @endtypography

    @if (!empty($getSchemaEventPlaceName($post)))
        @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0']])
            {!! $getSchemaEventPlaceName($post) !!}
        @endtypography
    @elseif (!empty($getSchemaEventOnlineAttendanceLabel($post)))
        @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0']])
            {{ $getSchemaEventOnlineAttendanceLabel($post) }}
        @endtypography
    @endif

    @if (!empty($getSchemaEventDate($post)))
        @typography(['variant' => 'meta', 'classList' => ['u-margin__y--0']])
            {!! $getSchemaEventDate($post) !!}@if (!empty($getSchemaEventHasMoreOccasions($post))) · {{ $getEventMoreOccasionsLabel() }}@endif
        @endtypography
    @endif
@endcollection__item
@endcollection
