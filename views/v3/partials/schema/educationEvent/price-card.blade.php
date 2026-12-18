@card([
    'heading' => $lang->priceTitle
])
    @slot('aboveContent')
        @if($priceIsFree)
            @typography(['variant' => 'p', 'classList' => ['u-margin__y--0']])
                {{ $lang->freeOfCharge }}
            @endtypography
        @elseif(!empty($priceItems))
            @listing([
                'list' => $priceItems
            ])
            @endlisting
        @endif

        @if(!empty($priceDescription))
            @typography(['element' => 'span', 'variant' => 'meta'])
                {{ $priceDescription }}
            @endtypography
        @endif
    @endslot
@endcard
