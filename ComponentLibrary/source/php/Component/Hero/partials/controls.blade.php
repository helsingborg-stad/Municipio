<button type="button" aria-label="Play or pause Hero media" class="{{ $baseClass }}__controls">
        @icon([
            'icon' => 'pause_circle',
            'size' => 'xl',
            'classList' => [$baseClass . '__animation-pause-button']
        ])
        @endicon

        @icon([
            'icon' => 'play_circle',
            'size' => 'xl',
            'classList' => [$baseClass . '__animation-play-button']
        ])
        @endicon
    </button>
