@slot('floating')
    @php($floatingCallToAction = $getFloatingCallToAction($post))
    @element($floatingCallToAction['wrapper'])
        @icon($floatingCallToAction['icon'])
        @endicon
    @endelement
@endslot
