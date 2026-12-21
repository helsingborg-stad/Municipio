<div class="{{ $baseClass }}__content">
                
    @if( $linkArgs )
        @link($linkArgs)
    @endif

    @include('Hero.partials.text')

    @if( $linkArgs )
        @endlink
    @endif

    @if( $buttonArgs )
        @button($buttonArgs)@endbutton
    @endif

    {{-- Oneline to enable the use of css:empty() function --}}
    @if ($isBlock)
        <div class="{{ $baseClass }}__inner-blocks u-hide-empty">{!! '<InnerBlocks />' !!}</div>
    @endif

</div>
