@if ($isAuthenticated)
    @include('partials.header.user.user')
@else
    @include('partials.header.user.login')
@endif
