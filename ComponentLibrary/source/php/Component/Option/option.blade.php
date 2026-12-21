<!-- option.blade.php -->
<div class="{{$class}}">
    <input {!! $attribute !!} type="{{$type}}"
        class="{{$baseClass}}__input"
        placeholder="{{$label}}"
        value="{{$value}}"
        @if($required)
            required
            data-required="1"
            aria-required="true"
            data-js-required
        @endif
        @if($checked !== false) checked @endif
        tabindex="0"
        aria-labelledby="label_{{ $id }}"
    >
    <label for="{{ $id }}" class="{{$baseClass}}__label">
        @element([
            'componentElement' => 'span',
            'classList' => [
                $baseClass . '__label-main'
            ]
        ])
            @if($type === 'checkbox')
                @icon([
                    'icon' => 'toggleCheckedCheckbox',
                    'size' => $size,
                    'classList' => [
                        $baseClass . '__icon'
                    ]
                ])
                @endicon
            @else
                @icon([
                    'icon' => 'toggleCheckedRadio',
                    'size' => $size,
                    'classList' => [
                        $baseClass . '__icon'
                    ]
                ])
                @endicon
            @endif
            @element([
                'componentElement' => 'span',
                'classList' => [
                    $baseClass . '__label-main-inner'
                ]
            ])
                @element([
                    'componentElement' => 'span',
                    'id' => 'label_' . $id,
                    'classList' => [
                        $baseClass . '__label-text'
                    ]
                ])
                    {!! $label !!}
                @endelement
                @if(!empty($descriptionSlotHasData))
                    @element([
                        'componentElement' => 'span',
                        'classList' => [
                            $baseClass . '__description'
                        ]
                    ])
                        {!! $description !!}
                    @endelement
                @endif
            @endelement
        @endelement
        @if(!empty($asideSlotHasData))
            @element([
                'classList' => [
                    $baseClass . '__aside'
                ]
            ])
                {!! $aside !!}
            @endelement
        @endif
    </label>
</div>
