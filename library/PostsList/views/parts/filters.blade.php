<style>
    html {
        scroll-behavior: unset !important;
    }
</style>

@element([
    'classList' => ['s-archive-filter']
])
    @card()
        @card__header([])
            @foreach($getTaxonomyFilterSelectComponentArguments() as $filter)
                @button([
                    'text' => $filter['label'],
                    'icon' => 'expand_all',
                    'size' => 'sm',
                    'style' => 'basic',
                    'attributeList' => [
                        'data-js-posts-list-filter-target' => $filter['name'],
                        'data-js-post-list-popover-target' => 'archive-filter-popover'
                    ]
                ])
                @endbutton
            @endforeach
        @endcard__header
        @card__footer([])
        @endcard__footer
    @endcard

    @popover([
        'id' => 'archive-filter-popover',
        'horizontalPlacement' => 'center',
        'verticalPlacement' => 'center',
        'backdrop' => true,
        'classList' => ['s-archive-filter__popover'],
        'attributeList' => [
            'data-js-post-list-popover' => '1'
        ]
    ])
        @card([
            'classList' => ['s-archive-filter__popover-content']
        ])
            @card__body([])
                @form([
                    'validation' => false,
                    'method' => 'GET',
                    'action' => '?q=form_component' . ($filterConfig->getAnchor() ? '#' . $filterConfig->getAnchor() . '_id' : '')
                ])
                        @foreach($getTaxonomyFilterSelectComponentArguments() as $filter)
                            @if(empty($filter['name']))
                                @continue;
                            @endif

                            @element([
                                'attributeList' => [
                                    'data-js-filter-item' => $filter['name'],
                                    'style' => 'display: none;'
                                ],
                                'classList' => ['s-archive-filter__item']
                            ])
                            <!-- Filter item: {{ $filter['name'] }} -->
                                @if(!empty($filter['checkboxes']))
                                    @include('parts.checkbox')
                                @else
                                    @include('parts.select')
                                @endif
                            @endelement
                        @endforeach
                @endform
            @endcard__body
        @endcard
    @endpopover
@endelement