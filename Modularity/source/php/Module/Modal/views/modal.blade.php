@include('module-shared.title', ['moduleTitleId' => 'mod-modal-' . $ID . '-label'])

@button([
    'href'             => '',
    'text'             => $buttonText,
    'icon'             => $buttonIcon,
    'size'             => $buttonSize,
    'color'            => $buttonColor,
    'style'            => $buttonStyle,
    'reversePositions' => $reversePosition,
    'classList'        => ['open-modal'],
    'attributeList'    => ['data-open' => 'modal-' . $modalId],
])
@endbutton
@modal([
    'isPanel'      => $modalIsPanel,
    'size'         => $modalSize,
    'padding'      => (int) $modalPadding,
    'borderRadius' => $modalBorderRadius,
    'heading'      => $useModalContentTitle ? (string) $modalContentTitle : '',
    'id'           => 'modal-' . $modalId
])
    {!! $modalContent !!}
@endmodal
