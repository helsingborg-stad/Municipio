{{-- App footer: tab bar shown instead of the site footer in app mode (component: @appFooter) --}}
@appFooter([
    'id' => 'app-footer',
    'items' => $appTabMenu ?? [],
    'iconOnly' => ($appAppearance['tabStyle'] ?? '') === 'icon',
    'color' => $appAppearance['activeTabColor'] ?? 'secondary',
    'ariaLabel' => __('App navigation', 'municipio'),
])
@endappFooter
