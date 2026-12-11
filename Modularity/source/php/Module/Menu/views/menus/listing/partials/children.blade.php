@if(!empty($menuItem['children']))
    @element([
        'componentElement' => 'div',
        'classList' => [
            'mod-menu__children',
            'u-margin__top--1',
            'o-layout-grid',
            'o-layout-grid--cols-1',
            'o-layout-grid--gap-3'
        ]
    ])
        @foreach($menuItem['visibleChildren'] as $child)
            @include('menus.listing.partials.child')
        @endforeach
    @endelement
    @if(!empty($menuItem['hiddenChildren']))
        @element([
            'classList' => [
                'mod-menu__expandable-wrapper'
            ]
        ])
            @element([
                'componentElement' => 'div',
                'attributeList' => [
                    'inert' => '',
                    'data-js-mod-menu-expandable-wrapper' => '1',
                ],
                'classList' => [
                    'mod-menu__children',
                    'mod-menu__children--hidden',
                    'o-layout-grid',
                    'o-layout-grid--cols-1',
                    'o-layout-grid--gap-3'
                ]
            ])
                @foreach($menuItem['hiddenChildren'] as $child)
                    @include('menus.listing.partials.child')
                @endforeach
            @endelement
        @endelement
    @endif
@endif
