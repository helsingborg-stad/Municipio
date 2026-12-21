@slider([
    'autoSlide' => false,
    'slidesPerPage' => 4,
    'peekSlides' => true,
    'narrowOnly' => true,
    'hideNavigationOnTouch' => true,
])

    @foreach (['Housing', 'Schools', 'Health and care', 'Culture and leisure'] as $index => $title)
        @slider__item([
            'classList' => ['c-slider__item--post'],
        ])
            @card([
                'link' => 'https://www.getmunicipio.com',
                'heading' => $title,
                'content' => 'Swipe sideways in a narrow container. In a wide container the cards form a grid.',
            ])
            @endcard
        @endslider__item
    @endforeach

@endslider
