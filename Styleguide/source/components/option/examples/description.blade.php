@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Basic",
])
    @slot('description')
        Description
    @endslot
@endoption

@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'size' => 'lg',
    'label' => "Basic lg",
])
    @slot('description')
        Description
    @endslot
@endoption

@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => 'Filled',
    'filled' => true
])
    @slot('description')
        Description
    @endslot
@endoption
@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Bordered",
    'bordered' => true
])
    @slot('description')
        Description
    @endslot
@endoption
@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Bordered & Filled",
    'bordered' => true,
    'filled' => true
])
    @slot('description')
        Description
    @endslot
@endoption