@if (!empty($url))
    @include('module-shared.title', ['moduleTitleId' => 'mod-audio-' . $ID . '-label', 'moduleTitleClassList' => ['module-title', 'u-text-align--' . $alignment]])
    @includeWhen($requiresAcceptance, 'partials.acceptance')
    @includeWhen(!$requiresAcceptance, 'partials.content')
@elseif ($canEditModules)
    @notice([
        'type' => 'info',
        'message' => [
            'title' => $lang->configurationTitle,
            'text' => $lang->configurationMessage,
        ],
        'icon' => ['name' => 'info'],
    ])
    @endnotice
@endif
