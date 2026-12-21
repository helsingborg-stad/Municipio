<!-- logotypegrid.blade.php -->
@if($items) 
    <div class="{{ $class }}" {!! $attribute !!}>
        @if($slider)
            @slider([
                'autoSlide' => count($items) > 1 ? $autoSlide : false,
                'peekSlides' => $peekSlides,
                'slidesPerPage' => $slidesPerPage,
                'showNavigation' => false,
                'shadow' => false,
                'ratio' => 'none',
            ])
                @foreach($items as $item)
                    @slider__item(['classList' => ['c-logotypegrid__slide']])
                        @if(!empty($item->url))
                            @include('Logotypegrid.partials.link', ['baseClass' => 'c-logotypegrid'])
                        @else
                            @include('Logotypegrid.partials.noLink', ['baseClass' => 'c-logotypegrid'])
                        @endif
                    @endslider__item
                @endforeach
            @endslider
        @else
        @foreach($items as $item)
            @if(!empty($item->url))
                @include('Logotypegrid.partials.link')
            @else
                @include('Logotypegrid.partials.noLink')
            @endif
        @endforeach
        @endif
    </div>
@endif
