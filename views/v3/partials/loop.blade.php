{!! $hook->innerLoopStart !!}

@if (!empty($post))
    @include('partials.article')
@endif

{!! $hook->innerLoopEnd !!}
