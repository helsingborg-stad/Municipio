@element([
    'componentElement' => 'fieldset',
    'classList' => [
        'c-field',
        's-archive-filter__fieldset'
    ],
    'attributeList' => [
        'aria-labelledby' => $filter['id']
    ]
])
    @include('parts.heading', ['itemCount' => count($filter['checkboxes'])])
    @card([])
        @card__body([
            'classList' => [
                's-archive-filter__checkboxes'
            ]
        ])
            @foreach ($filter['checkboxes'] as $checkbox)
                @option($checkbox)@endoption
            @endforeach
        @endcard__body
    @endcard
@endelement