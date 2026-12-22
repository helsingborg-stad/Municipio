    @if ($meta)
        @typography(['classList' => [$baseClass . '__meta']])
            {!! $meta !!}
        @endtypography
    @endif
    @if ($title)
        @typography(['variant' => 'h1', 'element' => 'h1', 'classList' => [$baseClass . '__title']])
            {!! $title !!}
        @endtypography
    @endif

    @if ($byline)
        @typography(['variant' => 'h2', 'element' => 'span', 'classList' => [$baseClass . '__byline']])
            {!! $byline !!}
        @endtypography
    @endif

    @if ($paragraph)
        @typography(['element' => 'p', 'classList' => [$baseClass . '__body']])
            {!! $paragraph !!}
        @endtypography
    @endif

