@collection__item([
    'link' => $post->getPermalink(),
    'classList' => $postViewStates->get($post)->classList,
    'context' => ['module.posts.collection__item'],
    'before' => $getReadingTime($post),
    'containerAware' => true,
    'bordered' => true,
    'attributeList' => array_merge($postViewStates->get($post)->attributeList ?: [
        'aria-labelledby' => 'post-' . $ID . '-' . $post->getId() . '-title'
    ])
])
    @includeWhen($getFloatingCallToAction($post) !== null, 'partials.floating')

    @slot('before')
        @if ($post->getImage())
            @image([
                'src' => $post->getImage(120,120)->getUrl(),
                'alt' => $post->getImage()->getAltText(),
            ])
            @endimage
        @endif
    @endslot
    @group([
        'direction' => 'vertical'
    ])
        @group([
            'justifyContent' => 'space-between',
            'normalizeChildren' => false
        ])
            @typography([
                'element' => 'h2',
                'variant' => 'h3',
                'id' => 'post-' . $ID . '-' . $post->getId() . '-title',
            ])
                {!! $post->getTitle() !!}
            @endtypography
            @if ($post->getIcon())
                @element([
                        'attributeList' => [
                            'style' => 'background-color: ' . $post->getIcon()->getCustomColor() ?? 'transparent' . ';',
                        ],
                        'classList' => [
                            'u-display--flex',
                            $post->getIcon()->getCustomColor() ? 'u-padding__x--1' : '',
                            $post->getIcon()->getCustomColor() ? 'u-padding__y--1' : '',
                            'u-rounded--full',
                            'u-detail-shadow-3'
                        ]
                    ])
                        @icon([
                            'icon' => $post->getIcon()->getIcon(),
                            'color' => 'white',
                            'size' => 'md'
                        ])
                        @endicon
                    @endelement
            @endif
        @endgroup
        @php($tags = $getTags($post))
        @if($tags)
            @tags([
                'tags' => $tags,
                'classList' => ['u-padding__y--2'],
                'format' => false
            ])
            @endtags
        @endif
        @typography([])
            {!! $getExcerpt($post) !!}
        @endtypography

    @endgroup
@endcollection__item
