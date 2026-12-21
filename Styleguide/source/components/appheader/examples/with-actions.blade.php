@appHeader([
    'title' => 'Evenemang',
    'backHref' => '#',
    'backLabel' => 'Back',
    'color' => 'primary',
])
    @slot('after')
        @button([
            'style' => 'basic',
            'color' => 'inherit',
            'icon' => 'share',
            'text' => 'Share',
            'classListText' => ['u-sr__only'],
        ])
        @endbutton
        @button([
            'style' => 'basic',
            'color' => 'inherit',
            'icon' => 'favorite',
            'text' => 'Save as favorite',
            'classListText' => ['u-sr__only'],
        ])
        @endbutton
    @endslot
@endappHeader
