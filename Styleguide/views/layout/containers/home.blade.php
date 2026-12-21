@extends('layout.master')

@section('content')
    <div class="container--doc l-docs--content o-type-container">
            @hasSection('doc-hero')
                @yield('doc-hero')
            @else
                @include('layout.partials.doc-hero', [
                    'title' => 'Helsingborg Styleguide',
                    'subtitle' => 'Find components, utilities and guidance quickly with a documentation-first layout.',
                    'primaryCta' => ['label' => 'Explore components', 'href' => '/components'],
                    'secondaryCta' => ['label' => 'Read setup guide', 'href' => '/setup'],
                    'shortcuts' => [
                        ['label' => 'Getting started', 'href' => '/setup'],
                        ['label' => 'Design builder', 'href' => '/design-builder'],
                        ['label' => 'Browser support', 'href' => '/about/browser-support'],
                        ['label' => 'Utilities', 'href' => '/utilities'],
                    ],
                ])
            @endif

            <div class="o-grid o-grid--large u-margin__top--2">
                <div class="o-grid-12">
                    <article class="article">
                        @yield('home-content')
                    </article>
                </div>
            </div>
    </div>
@stop
