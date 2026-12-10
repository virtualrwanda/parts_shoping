@extends('admin.layouts.app')
@section('title', 'Edit Product')
@section('content')
<h1>Edit product</h1>
<div class="card mb-4"><div class="card-body">
<form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
@csrf @method('PUT')
@include('admin.products.partials.form')
</form></div></div>
<!-- Product Information Summary -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle"></i> Product Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <th>Created</th>
                        <td>
                            {{ $product->created_at->format('M d, Y H:i:s') }}
                            @if($product->createdBy)
                                <small class="text-muted">by {{ $product->createdBy->name }}</small>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Last Updated</th>
                        <td>
                            {{ $product->updated_at->format('M d, Y H:i:s') }}
                            @if($product->latestActivity && $product->latestActivity->user)
                                <small class="text-muted">by {{ $product->latestActivity->user->name }}</small>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Total Updates</th>
                        <td>
                            <span class="badge bg-info">{{ $product->activityLogs()->where('action', 'updated')->count() }}</span>
                        </td>
                    </tr>
                    <tr>
                        <th>Product ID</th>
                        <td><code>#{{ $product->id }}</code></td>
                    </tr>
                    <tr>
                        <th>SKU</th>
                        <td><code>{{ $product->sku }}</code></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-file-alt"></i> Quick Stats</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-muted">Stock</small>
                            <h4 class="mb-0 
                                @if($product->stock > 10) text-success
                                @elseif($product->stock > 0) text-warning
                                @else text-danger @endif">
                                {{ $product->stock }}
                            </h4>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-muted">Images</small>
                            <h4 class="mb-0 text-info">{{ count($product->images ?? []) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-muted">Price</small>
                            <h5 class="mb-0">{{ \App\Support\Money::format($product->price) }}</h5>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-muted">Status</small>
                            <h6 class="mb-0">
                                <span class="badge bg-{{ $product->is_active ? 'success' : 'danger' }}">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($product->is_featured)
                                    <span class="badge bg-warning">Featured</span>
                                @endif
                            </h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Activity History -->
@include('admin.products.partials.history')
@endsection