@if(!empty($tabMenu['items']))
    @nav([
        'id' => 'tabs',
        'items' => $tabMenu['items'],
        'direction' => 'horizontal',
        'includeToggle' => false,
        'allowStyle' => true,
        'buttonColor' => $menuItem->getButtonColor(),
        'buttonStyle' => $menuItem->getButtonStyle(),
        'buttonSize' => $menuItem->getButtonSize(),
        'height' => 'sm',
        'classList' => array_merge($menuItem->getCssClasses(), [$alignment === 'center' ? 'u-justify-content--center' : '', $alignment === 'right' ? 'u-justify-content--end' : ''])
    ])
    @endnav
@endif