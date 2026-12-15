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
                        'data-js-posts-list-taxonomy-filter-button' => $filter['name'],
                        'data-js-popover-target' => 'archive-filter-popover'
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
        'type' => 'manual',
        'horizontalPlacement' => 'center',
        'verticalPlacement' => 'center',
        'classList' => ['s-archive-filter__popover']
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
                                'data-js-filter-item' => $filter['name']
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