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
    @if (empty($appBar['backUrl']) && !empty($appFavoritesList))
        @slot('start')
            <button type="button" class="c-appheader__button" data-js-app-favorites-toggle aria-pressed="false" aria-controls="app-favorites" aria-label="{{ __('Show favorites', 'municipio') }}">
                @icon(['icon' => 'favorite', 'size' => 'md', 'filled' => false, 'classList' => ['app-heart--off']])
                @endicon
                @include('partials.app-mode.heart-filled')
            </button>
        @endslot
    @endif

    @slot('end')
        @if (!empty($appFiltersToggle))
            <button type="button" class="c-appheader__button" data-js-app-filters-toggle aria-pressed="false" aria-label="{{ __('Show filters', 'municipio') }}">
                @icon(['icon' => 'tune', 'size' => 'md'])
                @endicon
            </button>
        @endif
        @if (!empty($appShare))
            <button type="button" class="c-appheader__button" data-js-app-share="{{ json_encode($appShare) }}" hidden aria-label="{{ __('Share', 'municipio') }}">
                @icon(['icon' => 'share', 'size' => 'md'])
                @endicon
            </button>
        @endif
        @if (!empty($appFavorite))
            <button type="button" class="c-appheader__button" data-js-app-favorite="{{ json_encode($appFavorite) }}" aria-pressed="false" aria-label="{{ __('Save as favorite', 'municipio') }}">
                @icon(['icon' => 'favorite', 'size' => 'md', 'filled' => false, 'classList' => ['app-heart--off']])
                @endicon
                @include('partials.app-mode.heart-filled')
            </button>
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
