@extends('shop.layout')
@section('title', 'Construction equipment bookings | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<div class="booking-page">
<div class="booking-page-heading"><div><span class="eyebrow">EQUIPMENT RENTALS</span><h1>Plan your equipment booking.</h1><p>Choose a machine, tell us about your site, and review the estimated rental cost.</p></div><a href="{{ route('shop.home') }}#rental-equipment" class="booking-back">← Back to rental equipment</a></div>
@php
$selectedListing = $listings->firstWhere('id', old('listing_id', request('listing'))) ?? $listings->first();
@endphp
@if($selectedListing)
@php
$initialUnit = old('duration_unit', 'days') === 'hours' ? 'hours' : 'days';
$initialDuration = max(1, min(10000, (int) old('duration', 1)));
$initialRate = $initialUnit === 'hours' ? $selectedListing->hourly_rate : $selectedListing->daily_rate;
@endphp
<div class="booking-workspace">
<section class="booking-form-panel">
<form id="booking-form" action="{{ route('equipment.store') }}" method="POST">@csrf
<fieldset><legend><span>01</span> Select your machine</legend><div class="booking-field"><label for="listing">Machine model</label><select name="listing_id" id="listing" required>
@foreach($listings as $listing)<option value="{{ $listing->id }}" data-type="{{ $machines[$listing->machine] }}" data-hour="{{ $listing->hourly_rate }}" data-day="{{ $listing->daily_rate }}" data-image="{{ asset('storage/'.$listing->image) }}" @selected($selectedListing->id === $listing->id)>{{ $listing->name }}</option>@endforeach
</select></div><p class="booking-field-help" id="machine-type">{{ $machines[$selectedListing->machine] }}</p></fieldset>
<fieldset><legend><span>02</span> Site &amp; schedule</legend><div class="booking-fields">
<div class="booking-field"><label for="location">Site location</label><input id="location" name="location" value="{{ old('location') }}" placeholder="District, sector, site landmark" maxlength="255" required></div>
<div class="booking-field"><label for="activity">Planned activity</label><input id="activity" name="activity" value="{{ old('activity') }}" placeholder="e.g. foundation excavation" maxlength="255" required></div>
<div class="booking-field"><label for="start_date">Preferred start date</label><input id="start_date" name="start_date" type="date" min="{{ now('Africa/Kigali')->toDateString() }}" value="{{ old('start_date') }}" required></div>
<div class="booking-field"><label for="duration">Rental duration</label><div class="booking-input-pair"><input id="duration" name="duration" type="number" min="1" max="10000" step="1" value="{{ old('duration', 1) }}" required><select id="duration-unit" name="duration_unit" aria-label="Rental duration unit">@foreach(['days' => 'Days', 'hours' => 'Hours'] as $value => $label)<option value="{{ $value }}" @selected($initialUnit === $value)>{{ $label }}</option>@endforeach</select></div></div>
</div></fieldset>
<fieldset><legend><span>03</span> Project area</legend><div class="booking-field"><label for="land_size">Land size &amp; unit</label><div class="booking-input-pair booking-area-pair"><input id="land_size" name="land_size" type="number" min="0.001" step="0.001" max="999999999" value="{{ old('land_size') }}" placeholder="e.g. 0.75" required><select name="land_unit" aria-label="Land area unit">@foreach(['m²' => 'Square metres (m²)', 'ha' => 'Hectares (ha)', 'acres' => 'Acres'] as $value => $label)<option value="{{ $value }}" @selected(old('land_unit') === $value)>{{ $label }}</option>@endforeach</select></div></div></fieldset>
<div class="booking-submit-area"><p>Your request is reviewed by our team. Machine availability and dates are confirmed before the booking is accepted.</p>@auth<button type="submit">Request booking <span aria-hidden="true">↗</span></button>@else<a class="button" href="{{ route('equipment.signin', ['listing' => $selectedListing->id]) }}">Sign in to request booking ↗</a>@endauth</div>
</form></section>
<aside class="booking-summary" aria-labelledby="booking-summary-heading"><div class="booking-summary-header"><span class="eyebrow">YOUR SELECTED MACHINE</span><h2 id="booking-summary-heading">Booking summary</h2></div><div class="booking-preview-image"><img id="machine-preview" width="640" height="400" src="{{ asset('storage/'.$selectedListing->image) }}" alt="{{ $selectedListing->name }}"></div><div class="booking-summary-body"><h3 id="machine-label">{{ $selectedListing->name }}</h3><dl class="booking-rate-grid"><div><dt>Hourly rental</dt><dd id="hourly-rate">{{ number_format($selectedListing->hourly_rate) }} RWF/hour</dd></div><div><dt>Daily rental</dt><dd id="daily-rate">{{ number_format($selectedListing->daily_rate) }} RWF/day</dd></div></dl><div class="booking-estimate"><span>Estimated rental total</span><output id="booking-price" aria-live="polite">{{ number_format($initialRate * $initialDuration) }} <small>RWF</small></output><p id="booking-calculation">{{ number_format($initialRate) }} RWF × {{ $initialDuration }} {{ $initialUnit }}</p></div><p class="booking-field-help">Based on the selected duration and published rental rate. Final availability is confirmed by our team.</p></div></aside>
</div>
<details class="booking-other-machines"><summary>Browse all {{ $listings->count() }} rental machines</summary><div class="rental-grid">@foreach($listings as $listing)<article class="rental-card"><a class="rental-image" href="{{ route('equipment.index', ['listing' => $listing->id]) }}#booking-form"><img src="{{ asset('storage/'.$listing->image) }}" alt="{{ $listing->name }}" loading="lazy" width="480" height="300"></a><div class="rental-card-body"><h3>{{ $listing->name }}</h3><p>{{ number_format($listing->hourly_rate) }} RWF/hour · {{ number_format($listing->daily_rate) }} RWF/day</p><a class="button" href="{{ route('equipment.index', ['listing' => $listing->id]) }}#booking-form">Book this machine</a></div></article>@endforeach</div></details>
@else<p class="notice">No rental machines are currently listed.</p>@endif
@if($bookings)
<details class="booking-history" @if(session('success')) open @endif><summary>Your equipment requests <span>{{ $bookings->total() }}</span></summary>
@forelse($bookings as $booking)<article class="order-card"><strong>#{{ $booking->id }} · {{ $machines[$booking->machine] }}</strong> <span class="badge">{{ ucfirst($booking->status) }}</span>@include('shop.partials.equipment-details')</article>@empty<p>No equipment requests yet.</p>@endforelse{{ $bookings->links() }}</details>
@endif
</div>
@if($selectedListing)<script src="{{ asset('js/equipment-booking.js') }}?v=1" defer></script>@endif
@endsection