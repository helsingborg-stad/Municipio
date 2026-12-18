@card([
    'heading' => $lang->factsTitle
])
    @slot('aboveContent')
        @element([
            'classList' => [
                'o-layout-grid',
                'o-layout-grid--cq',
                'o-layout-grid--cols-2@md',
                'o-layout-grid--gap-4'
            ]
        ])
            @foreach($facts as $fact)
                @element([])
                    @typography(['element' => 'h3', 'variant' => 'h5', 'classList' => ['u-margin__y--0']])
                        {{ $fact->label }}
                    @endtypography
                    @typography(['variant' => 'p', 'classList' => ['u-margin__y--0']])
                        {{ $fact->value }}
                    @endtypography
                @endelement
            @endforeach
        @endelement
    @endslot
@endcard
