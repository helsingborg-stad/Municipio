@if (empty($hideTitle) && !empty($postTitle) && !empty($titleIcon))
    @group([
        'direction' => 'horizontal',
        'justifyContent' => 'space-between'
    ])
        @include('module-shared.title', [
            'moduleTitleClassList' => empty($classList) ? ['module-title'] : array_merge(['module-title', 'u-margin--0'], $classList)
        ])

        @icon($titleIcon)
        @endicon
    @endgroup
@else
    @include('module-shared.title', [
        'moduleTitleClassList' => empty($classList) ? ['module-title', 'u-margin--0'] : array_merge(['module-title', 'u-margin--0'], $classList)
    ])
@endif
