@group([
    'display' => 'flex',
    'alignItems' => 'center',
    'gap' => '2',
])
    @typography([
        'element' => 'h2',
        'id' => $filter['id'],
        'attributeList' => [
            'style' => 'line-height: unset;'
        ]
    ])
        {{ $filter['label'] }}
    @endtypography
    @typography([
        'element' => 'span',
        'classList' => [
            'u-color__text--primary'
        ]
    ])
        {{ count($filter['options']) }}
    @endtypography
@endgroup
@select([
    'name' => $filter['name'],
    'required' => $filter['required'],
    'placeholder' => $filter['placeholder'],
    'multiple' => $filter['multiple'],
    'options' => $filter['options'],
    'attributeList' => [
        'aria-labelledby' => $filter['id']
    ]
])
@endselect