@element([
    'classList' => array_merge([
        'o-layout-grid',
        'o-layout-grid--cq'
    ], $classList)
])
    @slider([
        'mobileOnly' => true,
        'autoSlide' => false,
        'repeatSlide' => false,
        'peekSlides' => true,
        'shadow' => false,
        'showNavigation' => false,
        'navigationHover' => false,
        'compactNavigation' => false,
        'slidesPerPage' => $slidesPerPage,
        'classList' => $wrapperClasses
    ])
        @foreach ($menu['items'] as $index => $menuItem)
            @include('menus.listing.components.menuItem')
        @endforeach
    @endslider
@endelement