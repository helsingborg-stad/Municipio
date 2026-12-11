@element([
    'componentElement' => 'body',
    'classList' => array_merge($classes ?? explode(' ', $bodyClass), ['o-type-viewport']),
    'attributeList' => array_merge(
        [
            'data-js-page-id' => $pageID,
            'data-js-post-type' => $postType,
            'data-scope' => $postTypeScope ?? null,
        ]
    )
])
    @yield('body-content')
    @stack('scripts')
@endelement
