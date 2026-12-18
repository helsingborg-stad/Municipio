{{-- The education event view does not read a chosen occasion, so link to the post itself. --}}
@include('post.schema.Event', ['eventLink' => $post->getPermalink()])
