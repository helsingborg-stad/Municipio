@if (!empty($url))
    @include('module-shared.title', ['moduleTitleId' => 'mod-audio-' . $ID . '-label', 'moduleTitleClassList' => ['module-title', 'u-text-align--' . $alignment]])
    @includeWhen($requiresAcceptance, 'partials.acceptance')
    @includeWhen(!$requiresAcceptance, 'partials.content')
@elseif (current_user_can('edit_modules'))
    @notice([
        'type' => 'info',
        'message' => [
            'title' => __('Audio', 'municipio'),
            'text' => $configurationMessage,
        ],
        'icon' => ['name' => 'info'],
    ])
    @endnotice
@endif
