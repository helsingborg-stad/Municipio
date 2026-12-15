@card([
    'heading' => $lang->placeTitle,
    'content' => $comesToYou ? $lang->comesToYou : ($place->address ?? null)
])
    @if(!empty($place->lat) && !empty($place->lng))
        @slot('beforeContent')
            @map([
                'height' => '250px',
                'markers' => [
                    [
                        'lat' => $place->lat,
                        'lng' => $place->lng,
                    ]
                ],
                'lat' => $place->lat,
                'lng' => $place->lng,
                'zoom' => 15
            ])
            @endmap
        @endslot
    @endif
    @if(!empty($onlineUrl))
        @slot('aboveContent')
            @typography(['variant' => 'p', 'classList' => ['u-margin__top--0']])
                {{ $lang->onlineNotice }}
            @endtypography
            @button([
                'href' => $onlineUrl,
                'color' => 'primary',
                'style' => 'filled',
                'size' => 'md',
                'icon' => 'open_in_new',
                'fullWidth' => false,
                'text' => $lang->onlineButton,
                'attributeList' => [
                    'style' => 'justify-self: start;',
                    'rel' => 'noopener',
                ],
                'target' => '_blank'
            ])
            @endbutton
        @endslot
    @endif
    @if(!empty($place->url))
        @slot('belowContent')
            @link(['href' => $place->url])
                {{ $lang->directionsLabel }}
            @endlink
        @endslot
    @endif
@endcard
