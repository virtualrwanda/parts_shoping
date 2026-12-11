@extends('admin.layouts.app')
@section('title', 'Order Details')
@section('content')
<h1>Order {{ $order->order_number }}</h1>
<a href="{{ route('admin.orders.index') }}" class="ui-button ui-secondary mb-3">Back to orders</a>
@if(session('success'))<div class="ui-alert ui-alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="ui-alert ui-alert-danger">{{ $errors->first() }}</div>@endif
<p>Customer: {{ $order->user->name ?? 'Guest' }}</p>
<p>Shipping address: {{ $order->shipping_address }}</p>
<p>Payment method: {{ $order->payment_method }}</p>
<p>Notes: {{ $order->notes }}</p>
<div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead><tbody>
@foreach($order->items as $item)
<tr><td>{{ $item->product_name }}</td><td>{{ \App\Support\Money::format($item->price) }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::format($item->total) }}</td></tr>
@endforeach
</tbody></table></div>
<p>Subtotal: {{ \App\Support\Money::format($order->subtotal) }} | Tax: {{ \App\Support\Money::format($order->tax) }} | Shipping: {{ \App\Support\Money::format($order->shipping) }}</p>
<p><strong>Total: {{ \App\Support\Money::format($order->total) }}</strong></p>
<form action="{{ route('admin.orders.update', $order) }}" method="POST">
@csrf @method('PUT')
@foreach(['status' => ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], 'payment_status' => ['unpaid', 'paid', 'refunded']] as $field => $options)
<label for="{{ $field }}" class="ui-label">{{ ucfirst(str_replace('_', ' ', $field)) }}</label>
<select id="{{ $field }}" name="{{ $field }}" class="ui-input mb-3">
@foreach($options as $option)<option value="{{ $option }}" @selected(old($field, $order->$field) === $option)>{{ ucfirst($option) }}</option>@endforeach
</select>
@endforeach
<button type="submit" class="ui-button ui-primary">Update order</button>
</form>
@endsection
