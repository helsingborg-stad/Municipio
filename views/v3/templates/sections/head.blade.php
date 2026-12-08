<head>
    <meta charset="utf-8">
    {{-- viewport-fit=cover in app mode: the app bar extends under the status bar of an installed web app --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0{{ ($viewMode ?? \Municipio\AppMode\ViewMode::Default)('app') ? ', viewport-fit=cover' : '' }}">

    <title>{!! $pageTitle !!}</title>

    <meta name="pubdate" content="{{ $pagePublished }}">
    <meta name="moddate" content="{{ $pageModified }}">

    <meta name="mobile-web-app-capable" content="yes">
    <meta name="format-detection" content="telephone=yes">
    <meta name="HandheldFriendly" content="true">

    <script>
        var ajaxurl = '{!! $ajaxUrl !!}';
    </script>

    @if ($structuredData)
        <script type="application/ld+json">
        {!! $structuredData !!}
        </script>
    @endif

    {{-- Styles. Use @push('styles') --}}
    @stack('styles')

    @include('templates.sections.image-preloads', [
        'lqipPreloadUrls' => \Municipio\ImagePreload\LqipPreloadRegistry::all(),
        'lqipPreloadFetchPriority' => \Municipio\ImagePreload\LqipPreloadRegistry::fetchPriority(),
        'heroImagePreload' => $heroImagePreload,
    ])

    {{-- Wordpress required call to wp_header() --}}
    {!! $wpHeader !!}

    {{-- Rss feed --}}
    @foreach ($rssFeedUrls as $rssFeedUrl)
        <link 
        rel="alternate" 
        type="application/rss+xml" 
        title="{{ $siteName }} » {{ $rssFeedUrl['rss2']->name }}" 
        href="{{ $rssFeedUrl['rss2']->url }}">
    @endforeach
</head>
