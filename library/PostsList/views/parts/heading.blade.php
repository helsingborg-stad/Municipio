@group([
    'display' => 'flex',
    'alignItems' => 'center',
    'gap' => '2',
    'classList' => [
        'u-padding__y--3'
    ]
])
    @typography([
        'element' => 'h2',
        'id' => $filter['id'],
        'attributeList' => [
            'style' => 'line-height: unset;'
        ]
    ])
        {{ $filter['label'] }}
    @endtypography
    @if(isset($itemCount))
        @typography([
            'element' => 'span',
            'classList' => [
                'u-color__text--primary'
            ]
        ])
            {{ $itemCount }}
        @endtypography
    @endif
@endgroup