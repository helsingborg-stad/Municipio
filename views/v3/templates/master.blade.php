<!DOCTYPE html>
<html {!! $languageAttributes !!}>

{{-- Content --}}
@section('body-content')
    <div class="site-wrapper">
        {{-- Banner Notices --}}
        @include('templates.sections.banner-notices')

        @if (($viewMode ?? \Municipio\AppMode\ViewMode::Default)('app'))
            {{-- App bar (app mode) --}}
            @include('partials.app-mode.app-header')
        @else
            {{-- Site banner --}}
            @include('templates.sections.site-banner')

            {{-- Site header --}}
            @include('templates.sections.site-header')

            {{-- Helper navigation --}}
            @include('templates.sections.helper-nav')
        @endif

        {{-- Hero area and top sidebar --}}
        @hasSection('hero-top-sidebar')
            @yield('hero-top-sidebar')
        @endif

        {{-- Before page layout --}}
        @section('before-layout')
        @show

        {{-- Notices before content --}}
        @include('templates.sections.content-notices')

        {{-- Page layout --}}
        <main id="main-content">
            @include('templates.sections.master.layout')
        </main>

        {{-- After page layout --}}
        @yield('after-layout')
        
        @if (($viewMode ?? \Municipio\AppMode\ViewMode::Default)('default'))
            {{-- Bottom sidebar --}}
            @include('templates.sections.bottom-sidebar')
        @endif
    </div>

    @if (($viewMode ?? \Municipio\AppMode\ViewMode::Default)('app'))
        {{-- Tab bar (app mode) --}}
        @include('partials.app-mode.app-footer')
    @else
        {{-- Pre footer image --}}
        @include('partials.pre-footer-image')

        @section('footer')
            @includeIf('partials.footer')
        @show

        {{-- Floating menu --}}
        @include('partials.navigation.floating')
    @endif

    {{-- Notices Notice::add() --}}
    {{-- Shows up in the bottom left corner as toast messages --}}
    @include('templates.sections.toast-notices')

    @include('templates.sections.styleguide-customize')
            
    {{-- Wordpress required call to wp_footer() --}}
    @if (wp_script_is('modularity-frontend-editor'))
        <template id="modularity-frontend-editor-areas">@stack('modularity-areas')</template>
    @endif
    {!! $wpFooter !!}
@stop

@include('templates.sections.component-assets')
@include('templates.sections.head')

{{-- Including body --}}
@include('templates.sections.body')

</html>
