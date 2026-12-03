@extends('templates.grid', ['layoutData' => [
    'addToDefaultClassList' => ['u-margin__y--4']
]])

@section('hero-top-sidebar')
    {{-- App mode: no breadcrumbs, print button or top sidebar. --}}
    @if (empty($isAppMode))
        @include('partials.navigation.helper', [
            'classList' => ['o-container', 'o-container--helper-nav'],
        ])
        @parent
    @endif
@stop

{{-- Adding expire notice if needed --}}
@section('above-before')
    @include('partials.schema.event.expired-notice', ['classes' => []])
@endsection

{{-- Main content area --}}
@section('layout')
    @if (!empty($isAppMode))
        @include('partials.app-mode.event')
    @else
    @scope(['name' => ['single-schema-event', $postType . '-single-schema-event']])
        @include('partials.schema.event.expired-notice', ['classes' => []])

        @section('above-content')
            @parent
        @stop

        @section('content')
            @include('partials.schema.event.image')
            @include('partials.schema.event.title-area')
            @include('partials.schema.event.description')
            @include('partials.schema.event.accessibility-features')
        @stop

        @section('sidebar-right-content')
            @include('partials.schema.event.place-card')
            @include('partials.schema.event.occassions-card')
            @include('partials.schema.event.booking-link-card')
            @include('partials.schema.event.links')
            @includeWhen(!empty($organizers), 'partials.schema.event.organizers-card')
        @stop

        @include('templates.sections.grid.content')

        @includeWhen($relatedEventsBlock, 'partials.schema.event.related-posts')
    @endscope
    @endif
@stop