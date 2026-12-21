        <div class="o-container">
              @group([
                'wrap' => 'wrap',
                'classList' => [$baseClass . '__content', 'o-grid']
            ])
                <div class="{{$baseClass}}__group {{$baseClass}}__image-container">
                    @image([
                        'src' => $image,
                        'classList' => ['u-margin__bottom--0', $baseClass . '__group-image'],
                        'cover' => true,
                        'imgAttributeList' => $imageAttributeList,
                        'preferSrcset' => true
                    ])
                    @endimage
                    @includeWhen($image, 'Hero.partials.controls')
                </div>
                <div class="{{$baseClass}}__group {{$baseClass}}__content-container">
                    @group([
                        'justifyContent' => 'center',
                        'direction' => 'vertical',
                        'classList' => [$baseClass . '__group-content']
                    ])
                        @if($customHeroData['contentSlotHasData'])
                            {!! $content !!}
                        @else
                            @include('Hero.partials.text')

                        @endif
                    @endgroup
                </div>
            @endgroup
        </div>
