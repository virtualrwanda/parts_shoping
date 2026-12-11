@extends('admin.layouts.app')
@section('title', 'Edit Product')
@section('content')
<h1>Edit product</h1>
<div class="ui-panel mb-4"><div class="ui-panel-body">
<form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
@csrf @method('PUT')
@include('admin.products.partials.form')
</form></div></div>
<!-- Product Information Summary -->
<div class="ui-grid mt-4">
    <div class="md:col-span-6">
        <div class="ui-panel">
            <div class="ui-panel-header">
                <h5><span aria-hidden="true">◇</span> Product Information</h5>
            </div>
            <div class="ui-panel-body">
                <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-compact ui-key-value">
                    <tr>
                        <th>Created</th>
                        <td>
                            {{ $product->created_at->format('M d, Y H:i:s') }}
                            @if($product->createdBy)
                                <small class="text-slate-600">by {{ $product->createdBy->name }}</small>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Last Updated</th>
                        <td>
                            {{ $product->updated_at->format('M d, Y H:i:s') }}
                            @if($product->latestActivity && $product->latestActivity->user)
                                <small class="text-slate-600">by {{ $product->latestActivity->user->name }}</small>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Total Updates</th>
                        <td>
                            <span class="ui-badge bg-info">{{ $product->activityLogs()->where('action', 'updated')->count() }}</span>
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
                </table></div>
            </div>
        </div>
    </div>
    
    <div class="md:col-span-6">
        <div class="ui-panel">
            <div class="ui-panel-header">
                <h5><span aria-hidden="true">◇</span> Quick Stats</h5>
            </div>
            <div class="ui-panel-body">
                <div class="ui-grid">
                    <div class="md:col-span-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-slate-600">Stock</small>
                            <h4 class="mb-0 
                                @if($product->stock > 10) text-emerald-700
                                @elseif($product->stock > 0) text-amber-700
                                @else text-rose-700 @endif">
                                {{ $product->stock }}
                            </h4>
                        </div>
                    </div>
                    <div class="md:col-span-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-slate-600">Images</small>
                            <h4 class="mb-0 text-cyan-700">{{ count($product->images ?? []) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="ui-grid mt-2">
                    <div class="md:col-span-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-slate-600">Price</small>
                            <h5 class="mb-0">{{ \App\Support\Money::format($product->price) }}</h5>
                        </div>
                    </div>
                    <div class="md:col-span-6">
                        <div class="border rounded p-2 text-center">
                            <small class="text-slate-600">Status</small>
                            <h6 class="mb-0">
                                <span class="ui-badge bg-{{ $product->is_active ? 'success' : 'danger' }}">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($product->is_featured)
                                    <span class="ui-badge bg-warning">Featured</span>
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