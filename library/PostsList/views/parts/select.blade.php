@include('parts.heading', ['itemCount' => count($filter['options'])])
@select([
    'name' => $filter['name'],
    'required' => $filter['required'],
    'placeholder' => $filter['placeholder'],
    'multiple' => $filter['multiple'],
    'options' => $filter['options'],
    'attributeList' => [
        'aria-labelledby' => $filter['id']
    ]
])
@endselect