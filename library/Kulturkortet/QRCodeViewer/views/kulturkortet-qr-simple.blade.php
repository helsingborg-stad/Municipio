@element([
    'classList' => array_filter(['kulturkortet-simple', !empty($isLogin) ? 'kulturkortet-simple--login' : null]),
])
    @typography([
        'element' => 'h2',
        'variant' => 'h4'
    ])
        {{ $lang['heading'] }}
    @endtypography

    @include('partials.wallet-notice')

    @if(!empty($notice))
        @notice($notice)
        @endnotice
    @endif

    @typography([
        'element' => 'p',
    ])
        {{ $lang['content'] }}
    @endtypography

    @button([
        'color' => 'primary',
        'href' => $url,
        'text' => $lang['actionLabel'],
        'classList' => ['u-margin__top--2'],
        'reversePositions' => true,
        'icon' => 'login',
        'attributeList' => ['rel' => 'nofollow'],
    ])
    @endbutton
@endelement