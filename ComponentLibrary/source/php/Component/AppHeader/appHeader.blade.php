<!-- appHeader.blade.php -->
<{{ $componentElement }} class="{{ $class }}" {!! $attribute !!}>
    <div class="{{ $baseClass }}__before">
        @if ($hasBackButton)
            @button([
                'href' => $backHref,
                'style' => 'basic',
                'color' => 'inherit',
                'icon' => 'arrow_back_ios_new',
                'text' => $backLabel,
                'classListText' => ['u-sr__only'],
                'classList' => [$baseClass . '__back'],
            ])
            @endbutton
        @endif
        @if ($beforeHasData)
            {!! $before !!}
        @endif
    </div>

    @typography([
        'element' => 'span',
        'variant' => 'h4',
        'classList' => [$baseClass . '__title'],
        'attributeList' => $titleAttributes,
    ])
        {{ $title }}
    @endtypography

    <div class="{{ $baseClass }}__after">
        @if ($afterHasData)
            {!! $after !!}
        @endif
    </div>
</{{ $componentElement }}>
