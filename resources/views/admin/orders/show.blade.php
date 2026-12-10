@extends('admin.layouts.app')
@section('title', 'Order Details')
@section('content')
<h1>Order {{ $order->order_number }}</h1>
<a href="{{ route('admin.orders.index') }}" class="btn btn-secondary mb-3">Back to orders</a>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p>Customer: {{ $order->user->name ?? 'Guest' }}</p>
<p>Shipping address: {{ $order->shipping_address }}</p>
<p>Payment method: {{ $order->payment_method }}</p>
<p>Notes: {{ $order->notes }}</p>
<table class="table"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead><tbody>
@foreach($order->items as $item)
<tr><td>{{ $item->product_name }}</td><td>{{ \App\Support\Money::format($item->price) }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::format($item->total) }}</td></tr>
@endforeach
</tbody></table>
<p>Subtotal: {{ \App\Support\Money::format($order->subtotal) }} | Tax: {{ \App\Support\Money::format($order->tax) }} | Shipping: {{ \App\Support\Money::format($order->shipping) }}</p>
<p><strong>Total: {{ \App\Support\Money::format($order->total) }}</strong></p>
<form action="{{ route('admin.orders.update', $order) }}" method="POST">
@csrf @method('PUT')
@foreach(['status' => ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], 'payment_status' => ['unpaid', 'paid', 'refunded']] as $field => $options)
<label for="{{ $field }}" class="form-label">{{ ucfirst(str_replace('_', ' ', $field)) }}</label>
<select id="{{ $field }}" name="{{ $field }}" class="form-select mb-3">
@foreach($options as $option)<option value="{{ $option }}" @selected(old($field, $order->$field) === $option)>{{ ucfirst($option) }}</option>@endforeach
</select>
@endforeach
<button type="submit" class="btn btn-primary">Update order</button>
</form>
@endsection
