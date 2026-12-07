@element([
    'classList' => ['o-container', 'o-layout-grid', 'o-layout-grid--gap-10']
])
    @typography([
        'element' => 'h2',
        'variant' => 'h2',
    ])
        {{ $lang->related }} {{ $postTypeDetails->labels->name }}
    @endtypography

    @element([
        'classList' => [
            'o-layout-grid',
            'o-layout-grid--cq',
            'o-layout-grid--cols-1',
            'o-layout-grid--cols-3@md',
            'o-layout-grid--gap-10'
        ]
    ])
    @foreach ($relatedPostItems as $relatedPostItem)
        <div class="o-grid-4@md u-margin__bottom--8">
            @segment($relatedPostItem['segment'])
                @if (!empty($relatedPostItem['floating']))
                    @slot('floating')
                        @element($relatedPostItem['floating']['wrapper'])
                            @icon($relatedPostItem['floating']['icon'])
                            @endicon
                        @endelement
                    @endslot
                @endif
            @endsegment
        </div>
    @endforeach
    @endelement
@endelement