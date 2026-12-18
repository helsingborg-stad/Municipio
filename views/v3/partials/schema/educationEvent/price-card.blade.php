@card([
    'heading' => $lang->priceTitle
])
    @slot('aboveContent')
        @if($priceIsFree)
            @typography(['variant' => 'p', 'classList' => ['u-margin__y--0']])
                {{ $lang->freeOfCharge }}
            @endtypography
        @else
            @foreach($priceItems as $priceItem)
                @typography(['variant' => 'p', 'classList' => ['u-margin__y--0']])
                    {{ $priceItem['label'] }}
                @endtypography
            @endforeach
        @endif

        @if(!empty($priceDescription))
            @typography(['element' => 'span', 'variant' => 'meta', 'classList' => ['u-display--block', 'u-margin__top--1']])
                {{ $priceDescription }}
            @endtypography
        @endif
    @endslot
@endcard
