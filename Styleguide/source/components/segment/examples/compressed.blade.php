{{-- A narrow list (container compressed-list) with compressed cards (--c-segment--compressed: 1). --}}
<div style="container: compressed-list / inline-size; max-width: 375px;">
    <div class="o-grid">
        @foreach ([342, 1015, 1016] as $imageId)
            <div class="o-grid-12">
                @segment([
                    'title'          => 'Fusce Amet Parturient Etiam Ridiculus Tellus',
                    'content'        => 'Curabitur blandit tempus porttitor.',
                    'layout'         => 'card',
                    'image'          => 'https://picsum.photos/id/' . $imageId . '/800/600',
                    'containerAware' => true,
                    'link'           => 'https://getmunicipio.com',
                    'attributeList'  => ['style' => '--c-segment--compressed: 1;'],
                ])
                @endsegment
            </div>
        @endforeach
    </div>
</div>
