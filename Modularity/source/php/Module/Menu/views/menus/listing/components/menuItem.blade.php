@element([
    'classList' => [
        'mod-menu__item',
        $spaced ? 'u-shadow--1' : ''
    ],
    'attributeList' => [
        'data-js-toggle-item' => 'mod-menu-item-' . $menuItem['id'] . '-' . $index . '-' . $menuIndex,
        'data-js-toggle-class' => "is-expanded",
        'data-js-mod-menu-item' => '1',
        'data-js-slider-slide' => '1'
    ]
])
        @element([
            'classList' => [
                'mod-menu__item-content',
                'o-layout-grid',
                'o-layout-grid--cols-1',
                'o-layout-grid--gap-3',
                $menuItem['hasHiddenChildren'] ? 'mod-menu__item-content--expandable' : ''
            ],
        ])
            @include('menus.listing.partials.heading')
            @include('menus.listing.partials.description')
            @include('menus.listing.partials.children')
        @endelement
        @include('menus.listing.partials.expand')
@endelement