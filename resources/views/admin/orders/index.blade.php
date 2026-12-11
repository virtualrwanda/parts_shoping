@extends('admin.layouts.app')

@section('title', 'Orders')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-4">
    <h1>Orders</h1>
    <a href="{{ route('admin.orders.create') }}" class="ui-button ui-primary">
        <span aria-hidden="true">+</span> Create Manual Order
    </a>
</div>

@if(session('success'))
<div class="ui-alert ui-alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
<div class="ui-alert ui-alert-danger">{{ session('error') }}</div>
@endif

@include('admin.layouts.report')
<div class="ui-panel">
    <div class="ui-panel-body">
        <div class="ui-table-scroll">
            <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-striped">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Shipping</th>
                        <th>Total</th>
                        <th>Order Status</th>
                        <th>Payment Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td><strong>#{{ $order->order_number }}</strong></td>
                        <td>
                            <div>{{ $order->user->name ?? 'Guest' }}</div>
                            <small class="text-slate-600">{{ $order->user->email ?? '' }}</small>
                        </td>
                        <td>{{ \App\Support\Money::format($order->subtotal) }}</td>
                        <td>{{ \App\Support\Money::format($order->tax) }}</td>
                        <td>{{ \App\Support\Money::format($order->shipping) }}</td>
                        <td><strong>{{ \App\Support\Money::format($order->total) }}</strong></td>
                        <td>
                            <span class="ui-badge bg-{{ $order->status == 'delivered' ? 'success' : ($order->status == 'processing' ? 'warning text-slate-700' : ($order->status == 'shipped' ? 'info text-slate-700' : ($order->status == 'cancelled' ? 'danger' : 'secondary'))) }}">
                                {{ ucfirst($order->status) }}
                            </span>
                        </td>
                        <td>
                            <span class="ui-badge bg-{{ $order->payment_status == 'paid' ? 'success' : ($order->payment_status == 'refunded' ? 'warning text-slate-700' : 'danger') }}">
                                {{ ucfirst($order->payment_status) }}
                            </span>
                        </td>
                        <td>{{ $order->created_at->format('M d, Y H:i') }}</td>
                        <td>
                            <a href="{{ route('admin.orders.show', $order) }}" class="ui-button ui-small ui-info text-slate-900">
                                <span aria-hidden="true">↗</span> Details
                            </a>
                            <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" class="inline-block">
                                @csrf @method('DELETE')
                                <button type="submit" aria-label="Delete" class="ui-button ui-small ui-danger" onclick="return confirm('Delete this order? This will restore product stock.')">
                                    <span aria-hidden="true">×</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center">No orders found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
