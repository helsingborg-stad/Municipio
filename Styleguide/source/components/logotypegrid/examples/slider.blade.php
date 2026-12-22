@logotypegrid([
    'slider' => true,
    'peekSlides' => 'always',
    'slidesPerPage' => 4,
    'items' => array_map(fn ($number) => [
        'logo' => '/assets/img/logotype.svg',
        'alt' => 'Partner ' . $number,
        'url' => 'https://getmunicipio.com',
    ], range(1, 8)),
])
@endlogotypegrid
