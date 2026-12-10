@extends('shop.layout')
@section('title', 'Your cart | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<span class="eyebrow">One step closer</span><h1>Your cart.</h1>
@if(!$lines)<div class="empty"><h2>A little room for something useful.</h2><p>Your cart is empty.</p><a class="button" href="{{ route('shop.home') }}#shop">Explore products</a></div>@else
<div class="columns"><div class="panel">@foreach($lines as $line)<div class="cart-row"><div><h3>{{ $line['product']->name }}</h3><span class="muted">{{ \App\Support\Money::format($line['price']) }} each</span></div><form method="POST" action="{{ route('cart.update', $line['product']) }}">@csrf @method('PATCH')<input name="quantity" aria-label="Quantity for {{ $line['product']->name }}" type="number" min="0" max="99" value="{{ $line['quantity'] }}"><button class="small">Update</button></form><strong>{{ \App\Support\Money::format($line['total']) }}</strong></div>@endforeach<p class="muted">Set quantity to 0 to remove an item. Availability is checked again at checkout.</p></div><aside class="panel"><h2>Order summary</h2><div class="summary-line"><span>Subtotal</span><strong>{{ \App\Support\Money::format($subtotal) }}</strong></div><p class="muted">Delivery fees appear at checkout. Prices include applicable taxes.</p><a class="button" href="{{ route('checkout') }}">Continue to checkout →</a></aside></div>@endif
@include('shop.partials.coupon')
@endsection
