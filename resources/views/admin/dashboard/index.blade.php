@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="row">
    <div class="col-12">
        <h1 class="mb-4">Dashboard</h1>
    </div>
    
    <!-- Stats Cards -->
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <h6 class="text-muted">Total Products</h6>
            <h3>{{ $totalProducts ?? 0 }}</h3>
            <small class="text-success"><i class="fas fa-arrow-up"></i> 12% increase</small>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <h6 class="text-muted">Total Orders</h6>
            <h3>{{ $totalOrders ?? 0 }}</h3>
            <small class="text-success"><i class="fas fa-arrow-up"></i> 8% increase</small>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <h6 class="text-muted">Revenue</h6>
            <h3>{{ \App\Support\Money::format($totalRevenue ?? 0) }}</h3>
            <small class="text-success"><i class="fas fa-arrow-up"></i> 15% increase</small>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stat-card">
            <h6 class="text-muted">Customers</h6>
            <h3>{{ $totalCustomers ?? 0 }}</h3>
            <small class="text-success"><i class="fas fa-arrow-up"></i> 5% increase</small>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Monthly Revenue</h5>
            </div>
            <div class="card-body">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Category Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Recent Orders</h5>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders ?? [] as $order)
                        <tr>
                            <td>#{{ $order->order_number }}</td>
                            <td>{{ $order->user->name ?? 'Guest' }}</td>
                            <td>{{ \App\Support\Money::format($order->total) }}</td>
                            <td><span class="badge bg-{{ $order->status == 'delivered' ? 'success' : ($order->status == 'processing' ? 'warning' : 'info') }}">
                                {{ ucfirst($order->status) }}
                            </span></td>
                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center">No orders found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Revenue Chart
const ctx1 = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Revenue',
            data: [1200, 1900, 3000, 2500, 4200, 3800],
            borderColor: '#3498db',
            tension: 0.1
        }]
    }
});

// Category Chart
const ctx2 = document.getElementById('categoryChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Vehicle Parts', 'Construction'],
        datasets: [{
            data: [45, 35],
            backgroundColor: ['#3498db', '#2ecc71', '#f39c12']
        }]
    }
});
</script>
@endsection