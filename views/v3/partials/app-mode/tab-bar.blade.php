{{-- Tab bar: shown instead of the footer in app mode --}}
@if (!empty($appTabMenu))
    <nav class="app-tab-bar" aria-label="{{ __('App navigation', 'municipio') }}">
        <ul class="app-tab-bar__list" style="--app-tab-bar-items: {{ count($appTabMenu) }};">
            @foreach ($appTabMenu as $item)
                <li class="app-tab-bar__item">
                    <a
                        class="app-tab-bar__link {{ !empty($item['active']) ? 'is-active' : '' }}"
                        href="{{ $item['href'] }}"
                        @if (!empty($item['active'])) aria-current="page" @endif
                    >
                        @if (!empty($item['icon']['icon']))
                            @icon(['icon' => $item['icon']['icon'], 'size' => 'lg', 'filled' => !empty($item['active']), 'classList' => ['app-tab-bar__icon']])
                            @endicon
                        @endif
                        <span class="app-tab-bar__label">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
