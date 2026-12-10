@extends('shop.layout')
@section('title', 'Construction equipment bookings | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<h1>Construction equipment bookings</h1>
@if($listings->isNotEmpty())
<h2>Machines available to request</h2>
<div class="grid">@foreach($listings as $listing)
<article class="panel"><img src="{{ asset('storage/'.$listing->image) }}" alt="{{ $listing->name }}" style="width:100%;height:160px;object-fit:contain">
<h3>{{ $listing->name }}</h3><p>{{ $machines[$listing->machine] }}</p>
<p>{{ number_format($listing->hourly_rate) }} RWF/hour · {{ number_format($listing->daily_rate) }} RWF/day</p>
<a href="{{ route('equipment.index', ['listing' => $listing->id]) }}#booking-form">Book this machine</a></article>
@endforeach</div>@endif
@php($selectedListing = $listings->firstWhere('id', old('listing_id', request('listing'))))
<div class="columns">
<section class="panel">
<form id="booking-form" action="{{ route('equipment.store') }}" method="POST">
@csrf
<label for="machine">Equipment type</label>
<select id="machine" name="machine" required>
@foreach($machines as $key => $label)
<option value="{{ $key }}" @selected(old('machine', $selectedListing?->machine ?? 'dump-truck') === $key)>{{ $label }}</option>
@endforeach
</select>
<label for="listing">Machine model</label>
<select name="listing_id" id="listing"><option value="">Request by type (price to be confirmed)</option>
@foreach($listings as $listing)<option value="{{ $listing->id }}" data-machine="{{ $listing->machine }}" data-hour="{{ $listing->hourly_rate }}" data-day="{{ $listing->daily_rate }}" data-image="{{ asset('storage/'.$listing->image) }}" @selected($selectedListing?->id === $listing->id)>{{ $listing->name }}</option>@endforeach</select>
<label for="location">Site location</label><input id="location" name="location" value="{{ old('location') }}" placeholder="District, sector and site landmark" maxlength="255" required>
<label for="activity">Planned activity</label><input id="activity" name="activity" value="{{ old('activity') }}" placeholder="For example, excavating a foundation" maxlength="255" required>
<label for="start_date">Preferred start date</label><input id="start_date" name="start_date" type="date" min="{{ now('Africa/Kigali')->toDateString() }}" value="{{ old('start_date') }}" required>
<label for="duration">Duration</label><input id="duration" name="duration" type="number" min="1" max="10000" value="{{ old('duration', 1) }}" required>
<select name="duration_unit" aria-label="Duration unit">@foreach(['days','hours'] as $unit)<option @selected(old('duration_unit') === $unit)>{{ $unit }}</option>@endforeach</select>
<label for="land_size">Land size</label><input id="land_size" name="land_size" type="number" min="0.001" step="0.001" max="999999999" value="{{ old('land_size') }}" required>
<select name="land_unit" aria-label="Land area unit">@foreach(['m²','ha','acres'] as $unit)<option @selected(old('land_unit') === $unit)>{{ $unit }}</option>@endforeach</select>
<p class="muted">Our team checks machine availability for your site and dates before confirming.</p>
<output id="booking-price" aria-live="polite"></output>
@auth<button>Request booking</button>@else<a class="button" href="{{ route('equipment.signin') }}">Sign in to book</a>@endauth
</form></section>
<aside class="panel"><h2>Machine preview</h2>
<img id="machine-preview" width="360" height="210" style="width:100%;height:auto" src="{{ asset('images/equipment/'.(array_key_exists(old('machine','dump-truck'), $machines) ? old('machine','dump-truck') : 'dump-truck').'.svg') }}" alt="Selected equipment type illustration">
<p id="machine-label" aria-live="polite">{{ $machines[old('machine','dump-truck')] ?? 'Dump Trucks' }}</p>
<p class="muted" id="preview-note">Choose a posted model to see its photo and price.</p></aside></div>
@if($bookings)
<h2>Your equipment requests</h2>
@forelse($bookings as $booking)<article class="order-card"><strong>#{{ $booking->id }} · {{ $machines[$booking->machine] }}</strong> <span class="badge">{{ ucfirst($booking->status) }}</span>
@include('shop.partials.equipment-details')
</article>@empty<p>No equipment requests yet.</p>@endforelse
{{ $bookings->links() }}
@endif
<script>
const equipmentSelect = document.getElementById('machine');
const listingSelect = document.getElementById('listing');
const bookingForm = document.getElementById('booking-form');
function refreshPreview() {
    const listing = listingSelect.selectedOptions[0];
    const posted = Boolean(listing.value);
    const label = posted ? listing.textContent : equipmentSelect.selectedOptions[0].textContent;
    document.getElementById('machine-preview').src = posted ? listing.dataset.image : @js(asset('images/equipment')) + '/' + equipmentSelect.value + '.svg';
    document.getElementById('machine-preview').alt = label;
    document.getElementById('machine-label').textContent = label;
    document.getElementById('preview-note').textContent = posted ? 'Photo of the posted machine.' : 'Equipment type illustration.';
    const hourly = bookingForm.elements.duration_unit.value === 'hours';
    const rate = Number(hourly ? listing.dataset.hour : listing.dataset.day);
    const duration = bookingForm.elements.duration.valueAsNumber;
    document.getElementById('booking-price').textContent = posted && duration > 0
        ? 'Booking price: ' + (rate * duration).toLocaleString() + ' RWF' : '';
    for (const option of listingSelect.options) {
        option.hidden = Boolean(option.value && option.dataset.machine !== equipmentSelect.value);
    }
}
equipmentSelect.addEventListener('change', () => {
    listingSelect.value = '';
    refreshPreview();
});
bookingForm.addEventListener('input', refreshPreview);
refreshPreview();
</script>
@endsection
