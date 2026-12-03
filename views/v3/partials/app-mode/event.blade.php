{{--
    Single event in app mode: one card like in an app.
    Image, title, a list of facts (place, time, tickets, price, link), more occasions, description.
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
@endphp
<article class="app-event">
    @if ($post->getImage())
        <div class="app-event__image">
            @image([
                'src' => $post->getImage(),
                'calculateAspectRatio' => false,
                'classList' => ['u-width--100', 'u-aspect-ratio--16-9'],
            ])
            @endimage
        </div>
    @endif

    <div class="app-event__body">
        @include('partials.schema.event.expired-notice', ['classes' => ['app-event__notice']])

        <h1 class="app-event__title">{!! $post->getTitle() !!}</h1>

        <ul class="app-event__facts">
            @if (!empty($place['address']))
                <li class="app-event__fact">
                    @if (!empty($place['url']))
                        <a class="app-event__fact-link" href="{{ $place['url'] }}" target="_blank" rel="noopener" aria-label="{{ $lang->directionsLabel }}: {{ wp_strip_all_tags(str_replace('<br>', ', ', $place['address'])) }}">
                    @endif
                        @icon(['icon' => 'location_on', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                        @endicon
                        <span class="app-event__fact-text">{!! $place['address'] !!}</span>
                    @if (!empty($place['url']))
                        </a>
                    @endif
                </li>
            @endif

            @if (!empty($onlineAttendance['notice']))
                <li class="app-event__fact">
                    @icon(['icon' => 'language', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                    @endicon
                    <span class="app-event__fact-text">{{ $onlineAttendance['notice'] }}</span>
                </li>
            @endif

            @if (!empty($currentOccasion))
                <li class="app-event__fact">
                    @icon(['icon' => 'schedule', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                    @endicon
                    <span class="app-event__fact-text">{{ $formatOccasion($currentOccasion) }}</span>
                </li>
            @endif

            @if (!empty($priceListItems) && empty($eventIsInThePast))
                <li class="app-event__fact">
                    @icon(['icon' => 'payments', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                    @endicon
                    <span class="app-event__fact-text">
                        @foreach ($priceListItems as $priceListItem)
                            {{ $priceListItem->getName() }}: {{ $priceListItem->getPrice() }}@if (!$loop->last)<br>@endif
                        @endforeach
                    </span>
                </li>
            @endif

            @if (!empty($bookingLink) && empty($eventIsInThePast))
                <li class="app-event__fact">
                    <a class="app-event__fact-link" href="{{ $bookingLink }}" target="_blank" rel="noopener">
                        @icon(['icon' => 'confirmation_number', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                        @endicon
                        <span class="app-event__fact-text">{{ $lang->bookingButton }}</span>
                        @icon(['icon' => 'open_in_new', 'size' => 'sm', 'classList' => ['app-event__fact-end']])
                        @endicon
                    </a>
                </li>
            @endif

            @if ($post->getSchemaProperty('url'))
                <li class="app-event__fact">
                    <a class="app-event__fact-link" href="{{ $post->getSchemaProperty('url') }}" target="_blank" rel="noopener">
                        @icon(['icon' => 'link', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                        @endicon
                        <span class="app-event__fact-text">{{ $lang->readMore }}</span>
                        @icon(['icon' => 'open_in_new', 'size' => 'sm', 'classList' => ['app-event__fact-end']])
                        @endicon
                    </a>
                </li>
            @endif
        </ul>

        @if (!empty($occasions) && count($occasions) > 1)
            <details class="app-event__occasions">
                <summary class="app-event__occasions-summary">
                    @icon(['icon' => 'calendar_month', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                    @endicon
                    <span class="app-event__fact-text">{{ $lang->moreOccasions }}</span>
                    @icon(['icon' => 'expand_more', 'size' => 'md', 'classList' => ['app-event__fact-end']])
                    @endicon
                </summary>
                <ul class="app-event__occasions-list">
                    @foreach ($occasions as $occasion)
                        @if (!$occasion->isCurrent())
                            <li>
                                <a href="{{ $occasion->getUrl() }}">{{ $formatOccasion($occasion) }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </details>
        @endif

        <div class="app-event__description">
            {!! $post->getContent() !!}

            @if (!empty($scheduleDescription))
                {!! $scheduleDescription !!}
            @endif
        </div>

        @if (!empty($accessibilityFeatures))
            <details class="app-event__occasions">
                <summary class="app-event__occasions-summary">
                    @icon(['icon' => 'accessible', 'size' => 'md', 'classList' => ['app-event__fact-icon']])
                    @endicon
                    <span class="app-event__fact-text">{{ $lang->accessibilityTitle }}</span>
                    @icon(['icon' => 'expand_more', 'size' => 'md', 'classList' => ['app-event__fact-end']])
                    @endicon
                </summary>
                <ul class="app-event__occasions-list">
                    @foreach ($accessibilityFeatures as $feature)
                        <li>{!! $feature !!}</li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</article>

@if (!empty($relatedEventsBlock))
    <section class="app-event__related">
        <h2 class="app-event__related-title">{!! $lang->relatedEventsTitle !!}</h2>
        {!! $relatedEventsBlock !!}
    </section>
@endif
