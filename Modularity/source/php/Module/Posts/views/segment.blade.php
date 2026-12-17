@includeWhen((!$hideTitle && !empty($postTitle))|| !empty($titleCTA), 'partials.post-title',
    ['titleCTA' => $titleCTA ?? null]
)
@includeWhen($preamble, 'partials.preamble')

@if($posts)
    <div class="o-grid{{ !empty($stretch) ? ' o-grid--stretch' : '' }} {{ !empty($noGutter) ? ' o-grid--no-gutter' : '' }} {{ (!empty($preamble)||(!$hideTitle && !empty($postTitle))) ? ' u-margin__top--4' : '' }}" 
        @if (!$hideTitle && !empty($postTitle)) aria-labelledby="{{ 'mod-posts-' . $ID . '-label' }}" @endif>
        @foreach ($posts as $post)
            @php($viewState = $postViewStates->get($post))
            <div class="{{ !empty($viewState->classList) ? implode(' ', $viewState->classList) : '' }}" 
            {{!empty($viewState->attributeList) ? implode(' ', array_map(function($key, $value) {
                return $key . '=' . $value;
            }, array_keys($viewState->attributeList), $viewState->attributeList)) : '' }}>
                @include('partials.post.segment')
            </div>
        @endforeach
    </div>

    @include('partials.more')

@endif
