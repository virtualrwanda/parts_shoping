@extends('admin.layouts.app')
@section('content')
<h1>Equipment booking requests</h1>
<section class="card card-body mb-4">
<h2>Post a machine</h2>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('admin.equipment.publish') }}" enctype="multipart/form-data">
@csrf
<label>Machine name or model <input class="form-control" name="name" value="{{ old('name') }}" required></label>
<label>Equipment type <select name="machine" class="form-select">@foreach(config('equipment') as $key => $label)<option value="{{ $key }}" @selected(old('machine') === $key)>{{ $label }}</option>@endforeach</select></label>
<label>Hourly rate (RWF) <input class="form-control" name="hourly_rate" type="number" min="1" required value="{{ old('hourly_rate') }}"></label>
<label>Daily rate (RWF) <input class="form-control" name="daily_rate" type="number" min="1" required value="{{ old('daily_rate') }}"></label>
<label>Machine photo <input class="form-control" name="image" type="file" accept="image/jpeg,image/png,image/webp" required></label>
<button class="btn btn-primary">Publish machine</button></form>
@foreach($listings as $listing)<p class="mt-3">{{ $listing->name }} · {{ number_format($listing->hourly_rate) }} RWF/hour · {{ number_format($listing->daily_rate) }} RWF/day</p>@endforeach
</section>
@foreach(['success','error'] as $key) @if(session($key))<p role="status">{{ session($key) }}</p>@endif @endforeach
@forelse($bookings as $booking)
<article class="card card-body mb-3"><h2>#{{ $booking->id }} · {{ config('equipment.'.$booking->machine) }}</h2>
<p>{{ $booking->name }} · {{ $booking->email }} · {{ ucfirst($booking->status) }}</p>
@include('shop.partials.equipment-details')
@if($booking->status === 'requested')<form method="POST" action="{{ route('admin.equipment.decide', $booking->id) }}">@csrf @method('PATCH')
<button class="btn btn-primary" name="status" value="confirmed">Confirm booking</button>
<button class="btn btn-outline-secondary" name="status" value="declined">Decline</button></form>@endif
</article>@empty<p>No equipment requests yet.</p>@endforelse
{{ $bookings->links() }}
@endsection
