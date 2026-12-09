<style>
    html {
        scroll-behavior: unset !important;
    }
</style>

<div class="s-archive-filter">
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

        @php($taxonomyFilters = $getTaxonomyFilterSelectComponentArguments())
        @if (!empty($taxonomyFilters))
        {{-- A column with its own grid, so that the filters are grid columns. The grid's content is replaced after each
             async filtering, so that term counts follow the selected filters. --}}
        <div class="o-grid-12 o-grid-auto@md">
        <div class="o-grid" data-js-posts-list-taxonomy-filters>
        @foreach ($taxonomyFilters as $selectArguments)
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
        </div>
        @endif

        <div class="o-grid-fit@xs o-grid-fit@sm o-grid-fit@md u-display--flex u-align-items--end">
            @button([
                ...$getFilterFormSubmitButtonArguments(),
                'color' => 'primary',
                'classList' => ['u-width--100@xs'],
            ])
            @endbutton
        </div>

        @if ($filterConfig->getResetUrl())
            <div class="o-grid-fit@xs o-grid-fit@sm o-grid-fit@md u-display--flex u-align-items--end">
                @button([
                    ...$getFilterFormResetButtonArguments(),
                    'classList' => ['u-width--100@xs'],
                ])
                @endbutton
            </div>
        @endif

    </div>
    
    @endform
</div>