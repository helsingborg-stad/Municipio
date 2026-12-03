<style>
    html {
        scroll-behavior: unset !important;
    }
</style>

<div class="s-archive-filter">
@dump($getTaxonomyFilterSelectComponentArguments())
    @card()
        @card__header([])
            @foreach($getTaxonomyFilterSelectComponentArguments() as $filter)
                @button([
                    'text' => $filter['label'],
                    'icon' => 'expand_all',
                    'size' => 'sm',
                    'attributeList' => [
                        'data-js-posts-list-taxonomy-filter-button' => $filter['name'] ?? ''
                    ]
                ])
                @endbutton
            @endforeach
            @if($filterConfig->isDateFilterEnabled())
                @button([
                    'text' => $lang->date,
                    'icon' => 'calendar_month',
                    'size' => 'sm'
                ])
                @endbutton
            @endif
        @endcard__header
        @card__footer([])
        @endcard__footer
    @endcard

    @popover([
        'id' => 'archive-filter-popover',
    ])
        @form([
            'validation' => false,
            'method' => 'GET',
            'action' => '?q=form_component' . ($filterConfig->getAnchor() ? '#' . $filterConfig->getAnchor() . '_id' : '')
        ])
            @accordion([])
                    @foreach($getTaxonomyFilterSelectComponentArguments() as $filter)
                        @accordion__item([
                            'heading' => $filter['label'],
                            'attributeList' => [
                                'data-js-posts-list-taxonomy-filter-item' => $filter['name'] ?? ''
                            ]
                        ])
                        @endaccordion__item
                    @endforeach
                    @if($filterConfig->isDateFilterEnabled())
                        @accordion__item([])
                        @endaccordion__item
                    @endif
            @endaccordion
        @endform
    @endpopover
    @form([
        'validation' => false,
        'method' => 'GET',
        'action' => '?q=form_component' . ($filterConfig->getAnchor() ? '#' . $filterConfig->getAnchor() . '_id' : '')
    ])

    @if ($filterConfig->isTextSearchEnabled())
        <div class="o-grid">
            <div class="o-grid-12">
                @field([
                    ...$getTextSearchFieldArguments(),
                    'classList' => ['u-width--100'],
                ])
                @endfield
            </div>
        </div>
    @endif

    @if ($filterConfig->isDateFilterEnabled())
        @element(['classList' => ['o-grid']])
            @element(['classList' => ['o-grid-12@xs', 'o-grid-auto@sm']])
                @field($getDateFilterFieldArguments()['from'])@endfield
            @endelement
            @element(['classList' => ['o-grid-12@xs', 'o-grid-auto@sm']])
                @field($getDateFilterFieldArguments()['to'])@endfield
            @endelement
        @endelement
    @endif

    <div class="o-grid u-align-content--end">

        {{-- Replaced after each async filtering, so that term counts follow the selected filters. --}}
        {{-- @popover([
            'id' => 'archive-filter-popover'
        ])
            Some popover
        @endpopover --}}
        <div class="s-archive-filter__taxonomies" data-js-posts-list-taxonomy-filters @if(!empty($filterConfig->getTaxonomiesEnabledForFiltering())) data-js-posts-list-filter-assets @endif>
        @dump($getTaxonomyFilterSelectComponentArguments())
        @foreach ($getTaxonomyFilterSelectComponentArguments() as $selectArguments)
            <div class="o-grid-12@xs o-grid-6@sm o-grid-auto@md u-level-4">
                @if (isset($selectArguments['checkboxes']))
                    <fieldset class="c-field s-archive-filter__fieldset">
                        <legend class="c-field__label">{{ $selectArguments['label'] }}</legend>
                        <div class="s-archive-filter__checkboxes">
                            @foreach ($selectArguments['checkboxes'] as $checkboxArguments)
                                @option($checkboxArguments)@endoption
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    @select([...$selectArguments, 'size' => 'md'])@endselect
                @endif
            </div>
        @endforeach
        </div>

        <div class="o-grid-fit@xs o-grid-fit@sm o-grid-fit@md u-display--flex u-align-items--end">
            @button([
                ...$getFilterFormSubmitButtonArguments(),
                'color' => 'primary',
                'classList' => ['u-display--block@xs', 'u-width--100@xs'],
            ])
            @endbutton
        </div>

        @if ($filterConfig->getResetUrl())
            <div class="o-grid-fit@xs o-grid-fit@sm o-grid-fit@md u-display--flex u-align-items--end">
                @button([
                    ...$getFilterFormResetButtonArguments(),
                    'classList' => ['u-display--block@xs', 'u-width--100@xs'],
                ])
                @endbutton
            </div>
        @endif

    </div>
    
    @endform
</div>