{{-- The education event view does not read a chosen occasion, so link to the post itself. --}}
{{-- Without occasions, show the run period, as the education event view does. --}}
@include('post.schema.Event', [
    'eventLink' => $post->getPermalink(),
    'eventDate' => $getSchemaEventDate($post) ?? $getSchemaEducationEventRunPeriod($post),
])
