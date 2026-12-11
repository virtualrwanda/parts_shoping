@extends('admin.layouts.app')
@section('title', 'Equipment bookings')
@section('content')
<h1>Equipment booking requests</h1>
<div class="flex flex-wrap gap-3"><a class="ui-button ui-primary" href="{{ route('admin.machines.create') }}">Add rental machine</a><a class="ui-button ui-secondary" href="{{ route('admin.machines.index') }}">Manage rental machines</a></div>
@foreach(['success','error'] as $key) @if(session($key))<p role="status">{{ session($key) }}</p>@endif @endforeach
@forelse($bookings as $booking)
<article class="ui-panel ui-panel-body mb-3"><h2>#{{ $booking->id }} · {{ config('equipment.'.$booking->machine) }}</h2>
<p>{{ $booking->name }} · {{ $booking->email }} · {{ ucfirst($booking->status) }}</p>
@include('shop.partials.equipment-details')
@if($booking->status === 'requested')<form method="POST" action="{{ route('admin.equipment.decide', $booking->id) }}">@csrf @method('PATCH')
<button class="ui-button ui-primary" name="status" value="confirmed">Confirm booking</button>
<button class="ui-button ui-secondary" name="status" value="declined">Decline</button></form>@endif
</article>@empty<p>No equipment requests yet.</p>@endforelse
{{ $bookings->links() }}
@endsection
