@include('module-shared.title')

@if ($images)
    @gallery([
        'list' => $images,
        'classList' => ['image-gallery'],
        'ariaLabels' => $ariaLabels,
    ])
    @endgallery
@endif
