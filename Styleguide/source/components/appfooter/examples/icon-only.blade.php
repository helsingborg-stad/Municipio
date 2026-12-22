<div style="position: relative; height: 80px; transform: translateZ(0);">
    @appFooter([
        'items' => [
            ['id' => 1, 'label' => 'Hem', 'href' => '#', 'icon' => ['icon' => 'home']],
            ['id' => 2, 'label' => 'Evenemang', 'href' => '#', 'icon' => ['icon' => 'calendar_month'], 'active' => true],
            ['id' => 3, 'label' => 'Mitt kort', 'href' => '#', 'icon' => ['icon' => 'badge']],
        ],
        'iconOnly' => true,
        'color' => 'primary',
    ])
    @endappFooter
</div>
