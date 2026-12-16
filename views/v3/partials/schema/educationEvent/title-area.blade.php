@element([
    'classList' => [
        'o-layout-grid--col-span-1',
        'o-layout-grid',
        'o-layout-grid--cols-12',
        'o-layout-grid--gap-4',
        'o-layout-grid--order-0',
        's-education-event-title'
    ],
])
    @element([
        'classList' => [
            'o-layout-grid--col-span-11',
        ]
    ])
        @typography(['element' => 'h1', 'variant' => 'h1', 'classList' => ['u-margin__y--0']])
            {!! $post->getTitle() !!}
        @endtypography
        @if(!empty($labels))
            @tags([
                'tags' => $labels,
                'format' => false,
                'classList' => ['u-margin__top--2']
            ])
            @endtags
        @endif
    @endelement
    @element([
        'classList' => [
            'o-layout-grid--justify-end'
        ]
    ])
        @if(!empty($dateBadgeDate))
            @datebadge([ 'date' => $dateBadgeDate ]) @enddatebadge
        @endif
    @endelement
@endelement
