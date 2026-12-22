<!-- appFooter.blade.php -->
@if (!empty($items))
    <{{ $componentElement }} class="{{ $class }}" {!! $attribute !!}>
        @nav([
            'items' => $items,
            'direction' => 'horizontal',
            'allowStyle' => false,
            'height' => $iconOnly ? 'md' : 'lg',
            'classList' => [$baseClass . '__nav'],
        ])
        @endnav
    </{{ $componentElement }}>
@endif
