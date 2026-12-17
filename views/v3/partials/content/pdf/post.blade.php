<article class="pdf-post {{ !empty($cover) || $hasMoreThanOnePost ? 'pdf-page-break' : '' }}">
    <script class="pdf-script" type="text/php">
        $GLOBALS['chapters']['{{$postIndex + 1}}'] = $pdf->get_page_number();
    </script>
    @php($featuredImage = $post->getImage(1080))
    @if (!empty($post->getTitle()))
        <h2 class="pdf-post__heading pdf-heading--h1" id="post-{{$postIndex}}">{{ $post->getTitle() }}</h2>
    @endif
    @if (!empty($featuredImage?->getUrl()))
        <img class="pdf-post__featured-image" src="{{ $featuredImage->getUrl() }}" alt="{{ $featuredImage->getAltText() ?? '' }}">
    @endif
    @if (!empty($post->getContent()))
        {!! $post->getContent() !!}
    @endif
</article>