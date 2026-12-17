@card([
    'heading' => $lang->registrationTitle
])
    @slot('aboveContent')
        @if(!empty($registrationDeadlines))
            @typography(['element' => 'span', 'classList' => ['u-bold']])
                {{ $lang->registrationDeadline }}
            @endtypography
            @foreach($registrationDeadlines as $deadline)
                @element([])
                    @typography(['element' => 'span', 'classList' => ['u-display--block']])
                        {{ $deadline->date }}
                    @endtypography
                    @if(!empty($deadline->description))
                        @typography(['element' => 'span', 'variant' => 'meta', 'classList' => ['u-display--block']])
                            {{ $deadline->description }}
                        @endtypography
                    @endif
                @endelement
            @endforeach
        @endif

        @if(!empty($bookingPeriod))
            @element([])
                @typography(['element' => 'span', 'classList' => ['u-bold', 'u-display--block']])
                    {{ $lang->bookingPeriod }}
                @endtypography
                @typography(['element' => 'span', 'classList' => ['u-display--block']])
                    {{ $bookingPeriod }}
                @endtypography
            @endelement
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
