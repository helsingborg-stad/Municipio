@group([
    'justifyContent'=> 'space-between',
])
    @typography([
        'element' => 'h1',
        'variant' => 'h1'
    ])
        {!! $post->getTitle() !!}
    @endtypography
    @if (!empty($callToActionItems['floating']['icon']) && !empty($callToActionItems['floating']['wrapper']))
        @element($callToActionItems['floating']['wrapper'] ?? [])
            @icon($callToActionItems['floating']['icon'])
            @endicon
        @endelement
    @endif
@endgroup