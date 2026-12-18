@element([
    'classList' => array_merge([
        'o-layout-grid',
        'o-layout-grid--cq'
    ], $classList)
])
    @element([
        'classList' => $wrapperClasses
    ])
        @slider($slider)
            @foreach ($menu['items'] as $index => $menuItem)
                @include('menus.listing.components.menuItem')
            @endforeach
        @endslider
    @endelement
@endelement