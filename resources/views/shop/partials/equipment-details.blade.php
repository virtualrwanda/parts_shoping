<p>{{ $booking->activity }} · {{ $booking->location }}</p>
@if($booking->machine_name)<p>Machine: {{ $booking->machine_name }}</p>@endif
@if($booking->unit_price !== null)<p>Booking price: {{ number_format($booking->booking_total) }} RWF ({{ number_format($booking->unit_price) }} RWF per {{ $booking->duration_unit === 'hours' ? 'hour' : 'day' }})</p>@endif
<p>Starting {{ $booking->start_date }} for {{ $booking->duration }} {{ $booking->duration_unit }} · Land area {{ $booking->land_size }} {{ $booking->land_unit }}</p>
