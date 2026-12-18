@segment([
    'layout'            => 'card',
    'image'             => $post->getImage(),
    'link'              => $eventLink ?? $getSchemaEventPermalink($post),
    'containerAware'    => true,
    'classList'         => ['s-posts-list-event'],
    'attributeList'     => ['data-js-posts-list-item' => true],
])
    @if(!empty($getSchemaEventDateBadgeDate($post)))
        @slot('floating')
            @datebadge([ 'date' => $getSchemaEventDateBadgeDate($post), 'size' => 'sm']) @enddatebadge
        @endslot
    @endif
    @slot('aboveContent')
        @typography(['element' => 'h2', 'variant' => 'h4', 'classList' => ['u-margin__top--0', 'u-margin__bottom--0']])
            {!!$post->getTitle()!!}
        @endtypography
    
        {{-- The same space below the title as between the place and the time. --}}
        @element(['classList' => ['u-margin__bottom--0', 'u-margin__top--05', 'u-display--flex', 'u-flex-direction--column', 'o-layout-grid--gap-1']])
            @if(!empty($getSchemaEventPlaceName($post)))
                @typography(['variant' => 'meta', 'classList' => ['u-margin__top--0', 'u-margin__bottom--0', 'u-display--flex', 'o-layout-grid--gap-1']])
                    @icon(['icon' => 'location_on', 'size' => 'sm', 'attributeList' => ['style' => 'margin-top: 2px;']])@endicon
                    {!! $getSchemaEventPlaceName($post) !!}
                @endtypography
            @endif
            @if(!empty($getSchemaEventOnlineAttendanceLabel($post)))
                @typography(['variant' => 'meta', 'classList' => ['u-margin__top--0', 'u-margin__bottom--0', 'u-display--flex', 'u-align-items--center', 'o-layout-grid--gap-1']])
                    @icon(['icon' => 'language', 'size' => 'sm'])@endicon
                    {{ $getSchemaEventOnlineAttendanceLabel($post) }}
                @endtypography
            @endif
            @if(!empty($eventDate ?? $getSchemaEventDate($post)))
                @typography(['variant' => 'meta', 'classList' => ['u-margin__top--0', 'u-margin__bottom--0', 'u-display--flex', 'o-layout-grid--gap-1']])
                    @icon(['icon' => 'event', 'size' => 'sm', 'attributeList' => ['style' => 'margin-top: 2px;']])@endicon
                    {!! $eventDate ?? $getSchemaEventDate($post) !!}
                @endtypography
            @endif
        @endelement

        @if(!empty($getSchemaEventHasMoreOccasions($post)))
            @element([
                'classList' => ['u-margin__top--2', 'u-border--1', 'u-rounded--1', 'u-border__color--primary', 'u-color__text--primary', 'u-preloader--no-border', 'u-display--inline-flex', 'u-rounded', 'u-align-content--center', 'u-padding__x--2', 'u-padding__y--1']
            ])
                @icon(['icon' => 'calendar_month', 'classList' => ['u-margin__right--1', 'u-align-items--center']])@endicon
                @typography(['element' => 'span', 'variant' => 'meta'])
                    {{ $getEventMoreOccasionsLabel() }}
                @endtypography
            @endelement
        @endif
    @endslot
@endsegment
