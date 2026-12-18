@extends('templates.grid', ['layoutData' => [
    'addToDefaultClassList' => ['u-margin__y--4']
]])

@section('hero-top-sidebar')
    @include('partials.navigation.helper', [
        'classList' => ['o-container', 'o-container--helper-nav'],
    ])
    @parent
@stop

{{-- Main content area --}}
@section('layout')
    @scope(['name' => ['single-schema-education-event', $postType . '-single-schema-education-event']])
        @include('partials.schema.educationEvent.expired-notice', ['classes' => []])

        @section('above-content')
            @parent
        @stop

        @section('content')
            @include('partials.schema.educationEvent.image')
            @include('partials.schema.educationEvent.title-area')
            @includeWhen(!empty($facts), 'partials.schema.educationEvent.facts-card')
            @include('partials.schema.educationEvent.description')
        @stop

        @section('sidebar-right-content')
            @include('partials.schema.educationEvent.place-card')
            @includeWhen(!empty($occasions) || !empty($runPeriod), 'partials.schema.educationEvent.occasions-card')
            @includeWhen((!empty($registrationUrl) || !empty($registrationInfo) || !empty($registrationDeadlines) || !empty($bookingPeriod)) && !$eventIsInThePast && !$registrationIsClosed, 'partials.schema.educationEvent.registration-card')
            @includeWhen($priceIsFree || !empty($priceItems) || !empty($priceDescription), 'partials.schema.educationEvent.price-card')
            @include('partials.schema.educationEvent.links')
            @includeWhen(!empty($organizers), 'partials.schema.educationEvent.organizers-card')
        @stop

        @include('templates.sections.grid.content')
    @endscope
@stop
