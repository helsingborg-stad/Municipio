@element([
    'componentElement' => 'section',
    'classList' => ['c-article']
])
    {!! $post->getContent() !!}
@endelement
