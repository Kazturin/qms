@extends('../layouts.main')
@section('content')

    @livewire('ticket-display', ['ticket' => $ticket])
@endsection


