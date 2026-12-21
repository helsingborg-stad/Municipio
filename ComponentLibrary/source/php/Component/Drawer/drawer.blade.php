<!-- drawer.blade.php -->
@if($toggleButtonData)
    @button($toggleButtonData)
    @endbutton
@endif

@popover([
    'id' => $id,
    'horizontalPlacement' => 'right',
    'verticalPlacement' => 'top',
    'backdrop' => true,
    'animation' => 'slide-in-right',
])
    @inheritboundary
    @element([
        'componentElement' => 'nav',
        'classList' => $classList,
        'attributeList' => $attributeList,
        'id' => $id . '-nav'
    ])
        @include('Drawer.partials.header')
        @include('Drawer.partials.body')
        @if ($afterMenuSlotHasData)
            {!! $afterMenu !!}
        @endif
    @endelement
    @endinheritboundary
@endpopover