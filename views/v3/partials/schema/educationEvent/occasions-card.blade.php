@card([])
    @card__body([])
        @typography([
            'element' => 'h2',
            'variant' => 'h3',
            'classList' => ['c-card__heading', 'u-margin__y--0']
        ])
            {{ $lang->occasionsTitle }}
        @endtypography

        @if(!empty($runPeriod))
            @element([
                'classList' => [
                    'u-display--flex',
                    'u-align-items--center',
                    'o-layout-grid--gap-2',
                    'u-margin__top--1'
                ]
            ])
                @icon([
                    'icon' => 'date_range',
                    'size' => 'lg'
                ])
                @endicon
                @element([])
                    @typography(['element' => 'span', 'classList' => ['u-bold', 'u-display--block']])
                        {{ $runPeriod }}
                    @endtypography
                    @typography(['element' => 'span', 'variant' => 'meta', 'classList' => ['u-display--block']])
                        {{ $lang->runPeriod }}
                    @endtypography
                @endelement
            @endelement
        @endif

        @foreach($occasions as $occasion)
            @element([
                'classList' => [
                    'u-display--flex',
                    'u-align-items--center',
                    'o-layout-grid--gap-2',
                    'u-margin__top--1'
                ]
            ])
                @icon([
                    'icon' => 'calendar_month',
                    'size' => 'lg'
                ])
                @endicon
                @element([])
                    @typography(['element' => 'span', 'classList' => ['u-bold', 'u-display--block']])
                        {{ $occasion->time }}
                    @endtypography
                    @if(!empty($occasion->description))
                        @typography(['element' => 'span', 'variant' => 'meta', 'classList' => ['u-display--block']])
                            {{ $occasion->description }}
                        @endtypography
                    @endif
                @endelement
            @endelement
        @endforeach
    @endcard__body
@endcard
