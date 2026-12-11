@if($type) 
  @paper(['padding' => '3'])

    @include('module-shared.title')

    @if($content)
      @typography([
        "element" => "p",
        "classList" => ["u-margin__top--0", "u-margin__bottom--2"]
      ])
        {{ $content }}
      @endtypography
    @endif
      
    @include('service.' . $type)

  @endpaper
@else
  @notice([
    'type' => 'info',
    'message' => [
      'title' => $lang->incomplete->title,
      'text' => $lang->incomplete->text,
    ],
    'icon' => [
        'name' => 'electrical_services'
    ]
  ])
  @endnotice
@endif
