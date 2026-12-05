{{-- App header: shown instead of the site header in app mode (component: @appHeader) --}}
{{-- Preview in a regular browser (?app=1): shown by the script, never in the app or an installed web app --}}
<div data-js-app-preview hidden>
    @notice([
        'type' => 'info',
        'stretch' => true,
        'icon' => ['icon' => 'smartphone', 'size' => 'md'],
        'message' => ['text' => __('Preview of the app', 'municipio')],
        'action' => ['text' => __('Show the website', 'municipio'), 'url' => '?app=0'],
    ])
    @endnotice
</div>
@appHeader([
    'id' => 'app-header',
    'title' => $appBar['title'] ?? '',
    'backHref' => $appBar['backUrl'] ?? '',
    'backLabel' => __('Back', 'municipio'),
    'color' => $appAppearance['barColor'] ?? 'secondary',
    'attributeList' => [
        'data-js-app-bar' => '',
        'data-js-app-config' => json_encode($appConfig ?? []),
    ],
])
    {{-- Actions are basic buttons that inherit the bar colour; the label is for screen readers --}}
    @if (empty($appBar['backUrl']) && !empty($appFavoritesList))
        @slot('before')
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'toggle' => true,
                'text' => __('Show favorites', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-favorites-toggle' => '', 'aria-controls' => 'app-favorites'],
            ])
                @icon(['icon' => 'favorite', 'size' => 'md', 'filled' => false, 'classList' => ['app-heart--off']])
                @endicon
                @include('partials.app-mode.heart-filled')
            @endbutton
        @endslot
    @endif

    @slot('after')
        @if (!empty($appFiltersToggle))
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'toggle' => true,
                'icon' => 'tune',
                'text' => __('Show filters', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-filters-toggle' => ''],
            ])
            @endbutton
        @endif
        @if (!empty($appShare))
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'icon' => 'share',
                'text' => __('Share', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-share' => json_encode($appShare), 'hidden' => 'hidden'],
            ])
            @endbutton
        @endif
        @if (!empty($appFavorite))
            @button([
                'style' => 'basic',
                'color' => 'inherit',
                'toggle' => true,
                'text' => __('Save as favorite', 'municipio'),
                'classListText' => ['u-sr__only'],
                'attributeList' => ['data-js-app-favorite' => json_encode($appFavorite)],
            ])
                @icon(['icon' => 'favorite', 'size' => 'md', 'filled' => false, 'classList' => ['app-heart--off']])
                @endicon
                @include('partials.app-mode.heart-filled')
            @endbutton
        @endif
    @endslot
@endappHeader

@if (!empty($appFavoritesList))
    {{-- Favorites (saved in the browser): the script fills the list from the item template, like the event list rows --}}
    <section
        class="app-favorites u-padding--2"
        id="app-favorites"
        hidden
        data-js-app-favorites
        aria-label="{{ __('Favorites', 'municipio') }}"
    >
        @collection(['compact' => true, 'classList' => ['app-event-row'], 'attributeList' => ['data-js-app-favorites-list' => '']])
        @endcollection

        <template data-js-app-favorite-template>
            @collection__item(['link' => '#'])
                @slot('before')
                    <img src="" alt="" loading="lazy">
                @endslot
                @typography(['element' => 'h2', 'variant' => 'h6', 'classList' => ['u-margin__y--0', 'app-event-row__title']])
                @endtypography
            @endcollection__item
        </template>

        <template data-js-app-favorites-empty-template>
            @notice([
                'type' => 'info',
                'icon' => ['icon' => 'favorite', 'size' => 'md'],
                'message' => ['text' => __('You have no favorites yet. Tap the heart on an event to save it here.', 'municipio')],
            ])
            @endnotice
        </template>
    </section>
@endif
