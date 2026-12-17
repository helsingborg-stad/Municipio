@if (empty($hideTitle) && !empty($postTitle))
    @typography([
        ...(!empty($moduleTitleId) ? ['id' => $moduleTitleId] : []),
        'element' => 'h2',
        'variant' => 'h3',
        'classList' => $moduleTitleClassList ?? ['module-title'],
    ])
        {!! $postTitle !!}
    @endtypography
@endif
