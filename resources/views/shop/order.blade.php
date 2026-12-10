@extends('shop.layout')
@section('title', 'Track order | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<span class="eyebrow">Order tracking</span><h1>{{ $order->order_number }}</h1><p class="muted">Placed {{ $order->created_at->format('d M Y, H:i') }} · Last updated {{ $order->updated_at->format('d M Y, H:i') }}</p>
@if($order->status === 'cancelled')<div class="notice error">This order has been cancelled.</div>@else
<ol class="tracking">@foreach(['pending' => 'Order received', 'processing' => 'Preparing', 'shipped' => 'On the way', 'delivered' => 'Delivered'] as $status => $label)<li class="{{ array_search($order->status, ['pending','processing','shipped','delivered']) >= $loop->index ? 'done' : '' }}">{{ $label }}</li>@endforeach</ol>@endif
<div class="columns"><section class="panel"><h2>Order details</h2>@foreach($order->items as $item)<div class="summary-line"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>{{ \App\Support\Money::format($item->total) }}</strong></div>@endforeach<div class="summary-line"><span>Delivery</span><span>{{ \App\Support\Money::format($order->shipping) }}</span></div><div class="summary-line"><span>Discount {{ $order->coupon_code }}</span><span>-{{ \App\Support\Money::format($order->discount) }}</span></div><div class="summary-line total"><span>Total</span><span>{{ \App\Support\Money::format($order->total) }}</span></div></section><aside class="panel"><h2>Delivery & payment</h2><p>{{ $order->shipping_address }}</p><p>{{ config('shop.payment_methods.'.$order->payment_method, str_replace('_', ' ', $order->payment_method)) }}</p><span class="badge">Payment: {{ ucfirst($order->payment_status) }}</span><p class="muted">Tracking reflects the latest status updated by our team.</p></aside></div>
@include('shop.momo')
@include('shop.pawapay')
<form class="section-gap" action="{{ route('orders.reorder', $order) }}" method="POST">@csrf<button>Buy these items again</button></form>
<p class="section-gap"><a class="button small" href="{{ route('support.index', ['order' => $order->id]) }}">Need help with this order?</a></p>
@endsection
