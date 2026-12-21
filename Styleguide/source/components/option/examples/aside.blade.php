@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Basic",
])
    @slot('aside')
        Aside
    @endslot
@endoption

@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Bordered",
    'bordered' => true,
])
    @slot('aside')
        Aside
    @endslot
@endoption

@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Filled",
    'filled' => true,
])
    @slot('aside')
        Aside
    @endslot
@endoption

@option([
    'type' => 'checkbox',
    'attributeList' => [
        'name' => 'CheckBoxGroup'
    ],
    'label' => "Filled & bordered",
    'filled' => true,
    'bordered' => true
])
    @slot('aside')
        Aside
    @endslot
@endoption