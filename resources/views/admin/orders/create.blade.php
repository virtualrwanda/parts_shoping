@extends('admin.layouts.app')
@section('title', 'Create Order')
@section('content')
<h1>Create Manual Order</h1>
@if($errors->any())
<div class="ui-alert ui-alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form action="{{ route('admin.orders.store') }}" method="POST">
    @csrf
    <label for="user_id" class="ui-label">Customer</label>
    <select id="user_id" name="user_id" class="ui-input mb-3" required>
        @foreach($customers as $customer)
        <option value="{{ $customer->id }}" @selected(old('user_id') == $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
        @endforeach
    </select>
    <label for="shipping_address" class="ui-label">Shipping address</label>
    <textarea id="shipping_address" name="shipping_address" class="ui-input mb-3" required>{{ old('shipping_address') }}</textarea>
    <label for="payment_method" class="ui-label">Payment method</label>
    <input id="payment_method" name="payment_method" class="ui-input mb-3" value="{{ old('payment_method', 'cash_on_delivery') }}" required>
    @foreach(['status' => ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], 'payment_status' => ['unpaid', 'paid', 'refunded']] as $field => $options)
    <label for="{{ $field }}" class="ui-label">{{ ucfirst(str_replace('_', ' ', $field)) }}</label>
    <select id="{{ $field }}" name="{{ $field }}" class="ui-input mb-3">
        @foreach($options as $option)<option value="{{ $option }}" @selected(old($field) === $option)>{{ ucfirst($option) }}</option>@endforeach
    </select>
    @endforeach
    <h2>Items</h2>
    <div id="items">
        @foreach(old('items', [['product_id' => '', 'quantity' => 1]]) as $index => $item)
        <div class="ui-grid mb-3 order-item">
            <div class="ui-col"><select name="items[{{ $index }}][product_id]" class="ui-input" aria-label="Product" required>
                @foreach($products as $product)<option value="{{ $product->id }}" @selected($item['product_id'] == $product->id)>{{ $product->name }} ({{ \App\Support\Money::format($product->sale_price ?? $product->price) }})</option>@endforeach
            </select></div>
            <div class="ui-col"><input type="number" name="items[{{ $index }}][quantity]" class="ui-input" aria-label="Quantity" min="1" value="{{ $item['quantity'] }}" required></div>
            <div class="ui-col-auto"><button type="button" class="ui-button ui-danger" onclick="if(document.querySelectorAll('.order-item').length > 1) this.closest('.order-item').remove()">Remove</button></div>
        </div>
        @endforeach
    </div>
    <button type="button" id="add-item" class="ui-button ui-secondary mb-3">Add item</button>
    <div><label for="notes" class="ui-label">Notes</label><textarea id="notes" name="notes" class="ui-input mb-3">{{ old('notes') }}</textarea></div>
    <button class="ui-button ui-primary" type="submit">Create order</button>
</form>
<script>
let nextItem = {{ count(old('items', [[]])) }};
document.getElementById('add-item').addEventListener('click', () => {
    const row = document.querySelector('.order-item').cloneNode(true);
    row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/items\[\d+\]/, `items[${nextItem}]`));
    row.querySelector('input').value = 1;
    document.getElementById('items').appendChild(row);
    nextItem++;
});
</script>
@endsection
