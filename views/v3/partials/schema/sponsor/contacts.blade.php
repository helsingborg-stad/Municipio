@foreach($contacts as $contact)
    @collection(['unbox' => true, 'bordered' => true])
        @if($contact['name'] || $contact['role'])
            @collection__item(['icon' => 'person', 'classList' => ['u-align-items--center']])
                @if($contact['name'])
                    @typography(['element' => 'h4']){{ $contact['name'] }}@endtypography
                @endif
                @if($contact['role'])
                    @typography([]){{ $contact['role'] }}@endtypography
                @endif
            @endcollection__item
        @endif
        @if($contact['email'])
            @collection__item(['icon' => 'mail_outline', 'link' => 'mailto:' . $contact['email'], 'classList' => ['u-align-items--center']])
                @typography(['variant' => 'email']){{ $contact['email'] }}@endtypography
            @endcollection__item
        @endif
        @if($contact['telephone'])
            @collection__item(['icon' => 'phone', 'link' => $contact['telephoneHref'] ? 'tel:' . $contact['telephoneHref'] : false, 'classList' => ['u-align-items--center']])
                @typography(){{ $contact['telephone'] }}@endtypography
            @endcollection__item
        @endif
        @if(!empty($contact['preferredContactMethod']))
            @collection__item(['icon' => 'contact_support', 'classList' => ['u-align-items--center']])
                @typography(['element' => 'p', 'variant' => 'meta'])@include('partials.schema.sponsor.label', ['labelKey' => 'preferred_contact'])@endtypography
                @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                    <strong>{{ $contact['preferredContactMethod'] }}</strong>
                @endtypography
            @endcollection__item
        @endif
    @endcollection
@endforeach
