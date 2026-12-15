@card([
    'heading' => $lang->registrationTitle
])
    @slot('aboveContent')
        @if(!empty($registrationDeadlines))
            @typography(['element' => 'span', 'classList' => ['u-bold']])
                {{ $lang->registrationDeadline }}
            @endtypography
            @listing([
                'list' => $registrationDeadlines
            ])
            @endlisting
        @endif

        @if(!empty($registrationInfo))
            @typography(['variant' => 'p', 'classList' => ['u-margin__top--0']])
                {{ $registrationInfo }}
            @endtypography
        @endif

        @if(!empty($registrationUrl))
            @button([
                'href' => $registrationUrl,
                'color' => 'primary',
                'style' => 'filled',
                'size' => 'md',
                'icon' => 'open_in_new',
                'fullWidth' => false,
                'text' => $lang->registrationButton,
                'classList' => [
                    'u-margin__top--2'
                ],
                'attributeList' => [
                    'style' => 'justify-self: start;',
                ],
                'target' => '_blank'
            ])
            @endbutton
        @endif
    @endslot
@endcard
