@include('module-shared.title')

@if (!empty($imageLink))
    @link([
        'href' => $imageLink,
        'classList' => ['u-no-decoration'],
    ])
        @include('partials.image')
    @endlink
@else
    @include('partials.image')
@endif
