{{-- App header: shown instead of the site header in app mode (component: @appHeader) --}}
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
    <section
        class="app-favorites"
        id="app-favorites"
        hidden
        data-js-app-favorites
        data-empty-text="{{ __('You have no favorites yet. Tap the heart on an event to save it here.', 'municipio') }}"
        aria-label="{{ __('Favorites', 'municipio') }}"
    >
        <ul class="app-favorites__list" data-js-app-favorites-list></ul>
    </section>
@endif
