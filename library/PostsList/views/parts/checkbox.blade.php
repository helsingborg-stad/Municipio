<fieldset class="c-field s-archive-filter__fieldset">
    <legend class="c-field__label">{{ $filter['label'] }}</legend>
    <div class="s-archive-filter__checkboxes">
        @foreach ($filter['checkboxes'] as $checkbox)
            @option($checkbox)@endoption
        @endforeach
    </div>
</fieldset>