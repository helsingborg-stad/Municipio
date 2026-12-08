{{-- 
    This is the main file for grid layout. Everything in here is full width.
    Go to layout.blade.php to see the main content area.
--}}
<!DOCTYPE html>
<html {!! $languageAttributes !!}>

{{-- Content --}}
@section('body-content')
    @include('templates.sections.banner-notices', [
        'classes' => []
    ])

    @if (($viewMode ?? \Municipio\AppMode\ViewMode::Default)('app'))
        {{-- App bar (app mode) --}}
        @include('partials.app-mode.app-header')
    @else
        {{-- Site banner --}}
        @include('templates.sections.site-banner', [
            'classes' => []
        ])

        {{-- Site header --}}
        @include('templates.sections.site-header', [
            'classes' => []
        ])
    @endif

    {{-- Hero area and top sidebar --}}
    @section('hero-top-sidebar')
        @includeIf('partials.hero', ['classes' => [], 'sliderAreaClasses' => [], 'quicklinksPlacement' => $quicklinksPlacement ?? null])
        @includeIf('partials.sidebar', ['id' => 'top-sidebar', 'classes' => []])
    @show

    {{-- Layout --}}
    @include('templates.sections.grid.layout', $layoutData ?? [])

    @if (($viewMode ?? \Municipio\AppMode\ViewMode::Default)('app'))
        {{-- Tab bar (app mode) --}}
        @include('partials.app-mode.app-footer')
    @else
        @include('templates.sections.bottom-sidebar')

        @section('footer')
            @includeIf('partials.footer')
        @show

        {{-- Floating menu --}}
        @include('partials.navigation.floating')
    @endif

    {{-- Toast notices --}}
    @include('templates.sections.toast-notices')

    {{-- Wordpress required call to wp_footer() --}}
    {!! $wpFooter !!}
@stop

@include('templates.sections.component-assets')
@include('templates.sections.head')


{{-- Including body --}}
@include('templates.sections.body', [
    'classes' => array_merge(
        explode(' ', $bodyClass),
        [
            'o-layout-grid',
            'o-layout-grid--cols-1',
        ]
    ),
])
</html>
