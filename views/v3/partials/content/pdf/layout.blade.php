<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{!empty($cover['heading']) ? $cover['heading'] : $lang['generatedPdf']}}</title>

    @if (!empty($fonts['googleFonts']))
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="{{$fonts['googleFonts']}}" rel="stylesheet">
    @endif

    @include('partials.content.pdf.typography')
    @include('partials.content.pdf.style')
</head>
<body>
    <footer>
        <span></span>
    </footer>
    
    @includeWhen(!empty($cover), 'partials.content.pdf.frontpage')

    @if (!empty($sortedPostsArray) && is_array($sortedPostsArray)) 
        @includeWhen($hasMoreThanOnePost, 'partials.content.pdf.table-of-contents')

        @php
            $postIndex = 0;
        @endphp

        @foreach ($sortedPostsArray as $postType => $sortedPosts)
            @foreach ($sortedPosts as $post)
                @include('partials.content.pdf.post', ['postIndex' => $postIndex])
                
                @php
                    $postIndex++;
                @endphp
            @endforeach
        @endforeach
    @endif
</body>
</html>