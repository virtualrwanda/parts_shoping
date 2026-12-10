@extends('shop.layout')
@section('title', 'My orders | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<span class="eyebrow">From our shop to your door</span><h1>Your orders.</h1>@forelse($orders as $order)<a class="order-card" href="{{ route('orders.show', $order) }}"><div class="summary-line"><strong>{{ $order->order_number }}</strong><span class="badge">{{ ucfirst($order->status) }}</span></div><p>{{ $order->created_at->format('d M Y') }} · {{ \App\Support\Money::format($order->total) }} · Payment {{ $order->payment_status }}</p><strong>Track order →</strong></a>@empty<div class="empty"><p>No orders yet.</p><a class="button" href="{{ route('shop.home') }}">Start shopping</a></div>@endforelse{{ $orders->links() }}
@endsection
