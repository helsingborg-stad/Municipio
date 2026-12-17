@scope(['name' => ['archive-link', $getPostType() . '-archive-link']])
    @element([
        'classList' => [
            't-read-more-section',
            'u-display--flex',
            'u-align-content--center',
            'u-margin__y--4',
        ],
    ])
        @button([
            ...$getArchiveLinkArguments(),
            'color' => 'secondary',
            'style' => 'filled',
            'classList' => ['u-flex-grow--1@xs', 'u-margin__x--auto'],
        ])
        @endbutton
    @endelement
@endscope
