{{-- App header: shown instead of the site header in app mode (component: @appHeader) --}}
@appHeader([
    'id' => 'app-header',
    'title' => $appBar['title'] ?? '',
    'titleHeadingLevel' => $appBar['titleHeadingLevel'] ?? 0,
    'backHref' => $appBar['backUrl'] ?? '',
    'backLabel' => __('Back', 'municipio'),
    'color' => $appAppearance['barColor'] ?? 'secondary',
    'attributeList' => [
        'data-js-app-bar' => '',
        'data-js-app-config' => json_encode($appConfig ?? []),
    ],
])
    {{-- Actions are basic buttons that inherit the bar colour; the label is for screen readers --}}
    @slot('after')
        @if (!empty($appFiltersToggle))
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'toggle' => true,
                'icon' => 'tune',
                'text' => __('Show filters', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-filters-toggle' => ''],
            ])
            @endbutton
        @endif
        @if (!empty($appShare))
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'icon' => 'share',
                'text' => __('Share', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-share' => json_encode($appShare), 'hidden' => 'hidden'],
            ])
            @endbutton
        @endif
    @endslot
@endappHeader

