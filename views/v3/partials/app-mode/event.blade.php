{{--
    Single event in app mode: one column like in an app, built from the website's components and partials.
    Image, title, a list of facts (place, time, price, tickets, link), more occasions, description, accessibility.
    Uses the same view data as the website view (Controller\SingularEvent).
--}}
@php
    // Same date format as the event lists, e.g. "4 december 2026 13:00 – 19:00".
    $formatOccasion = static function ($occasion): string {
        // The start date is local time; parse it in the site timezone so wp_date() does not shift it.
        $start = date_create_immutable((string) $occasion->getStartDate(), wp_timezone());
        $label = $start ? wp_date('j F Y H:i', $start->getTimestamp()) : (string) $occasion->getStartDate();

        return trim($label . ' – ' . $occasion->getEndTime(), ' –');
    };
    $external = ['target' => '_blank', 'rel' => 'noopener'];
@endphp

{{-- Full width image, like the hero on the start page --}}
<div class="app-event-image">
    @include('partials.schema.event.image')
</div>

@paper(['classList' => ['u-padding__x--2', 'u-padding__y--3']])
    @include('partials.schema.event.expired-notice', ['classes' => ['u-margin__bottom--2']])

    @typography(['element' => 'h1', 'variant' => 'h3', 'classList' => ['u-margin__top--0']])
        {!! $post->getTitle() !!}
    @endtypography

    @collection(['unbox' => true, 'compact' => true, 'classList' => ['app-event-facts']])
        @if (!empty($place['address']))
            @collection__item([
                'icon' => 'location_on',
                'link' => $place['url'] ?? '',
                'attributeList' => !empty($place['url'])
                    ? $external + ['aria-label' => $lang->directionsLabel . ': ' . wp_strip_all_tags(str_replace('<br>', ', ', $place['address']))]
                    : [],
            ])
                {!! $place['address'] !!}
            @endcollection__item
        @endif

        @if (!empty($onlineAttendance['notice']))
            @collection__item(['icon' => 'language'])
                {{ $onlineAttendance['notice'] }}
            @endcollection__item
        @endif

        @if (!empty($currentOccasion))
            @collection__item(['icon' => 'schedule'])
                {{ $formatOccasion($currentOccasion) }}
            @endcollection__item
        @endif

        @if (!empty($priceListItems) && empty($eventIsInThePast))
            @collection__item(['icon' => 'payments'])
                @foreach ($priceListItems as $priceListItem)
                    {{ $priceListItem->getName() }}: {{ $priceListItem->getPrice() }}@if (!$loop->last)<br>@endif
                @endforeach
            @endcollection__item
        @endif

        @if (!empty($bookingLink) && empty($eventIsInThePast))
            @collection__item(['icon' => 'confirmation_number', 'link' => $bookingLink, 'attributeList' => $external])
                {{ $lang->bookingButton }}
            @endcollection__item
        @endif

        @if ($post->getSchemaProperty('url'))
            @collection__item(['icon' => 'link', 'link' => $post->getSchemaProperty('url'), 'attributeList' => $external])
                {{ $lang->readMore }}
            @endcollection__item
        @endif
    @endcollection

    @if ((!empty($occasions) && count($occasions) > 1) || !empty($accessibilityFeatures))
        @accordion(['classList' => ['u-margin__top--2']])
            @if (!empty($occasions) && count($occasions) > 1)
                @accordion__item(['heading' => $lang->moreOccasions])
                    @collection(['unbox' => true, 'compact' => true])
                        @foreach ($occasions as $occasion)
                            @if (!$occasion->isCurrent())
                                @collection__item(['link' => $occasion->getUrl(), 'icon' => 'chevron_forward', 'iconLast' => true])
                                    {{ $formatOccasion($occasion) }}
                                @endcollection__item
                            @endif
                        @endforeach
                    @endcollection
                @endaccordion__item
            @endif

            @if (!empty($accessibilityFeatures))
                @accordion__item(['heading' => $lang->accessibilityTitle])
                    @collection(['unbox' => true, 'compact' => true])
                        @foreach ($accessibilityFeatures as $feature)
                            @collection__item(['icon' => 'accessible'])
                                {!! $feature !!}
                            @endcollection__item
                        @endforeach
                    @endcollection
                @endaccordion__item
            @endif
        @endaccordion
    @endif

    @include('partials.schema.event.description')
@endpaper

@includeWhen(!empty($relatedEventsBlock), 'partials.schema.event.related-posts')
