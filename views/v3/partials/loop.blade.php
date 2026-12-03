{!! $hook->innerLoopStart !!}

@if (!empty($post))
    {{-- Legacy post properties are passed on as view variables until article.blade.php uses PostObjectInterface only. --}}
    @include('partials.article', array_merge(
        $post instanceof \JsonSerializable ? (array) $post->jsonSerialize() : (array) $post,
        ['featuredImage' => $featuredImage]
    ))
@endif

{!! $hook->innerLoopEnd !!}
