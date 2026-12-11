@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-4">
    <h1>Products</h1>
    <a href="{{ route('admin.products.create') }}" class="ui-button ui-primary">
        <span aria-hidden="true">+</span> Add Product
    </a>
</div>

@if(session('success'))
<div class="ui-alert ui-alert-success">{{ session('success') }}</div>
@endif

@include('admin.layouts.report')
<div class="ui-panel">
    <div class="ui-panel-body">
        <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Images</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr>
                    <td>{{ $product->id }}</td>
                    <td>
                        @if($product->images && count($product->images) > 0)
                            <img src="{{ asset('storage/' . $product->images[0]) }}" 
                                 alt="{{ $product->name }}" 
                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                        @else
                            <img src="{{ asset('images/no-image.png') }}" 
                                 alt="No image" 
                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                        @endif
                    </td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->category->name ?? 'Uncategorized' }}</td>
                    <td>
                        @if($product->sale_price)
                            <del>{{ \App\Support\Money::format($product->price) }}</del>
                            <span class="text-emerald-700">{{ \App\Support\Money::format($product->sale_price) }}</span>
                        @else
                            {{ \App\Support\Money::format($product->price) }}
                        @endif
                    </td>
                    <td>
                        <span class="ui-badge bg-{{ $product->stock > 10 ? 'success' : ($product->stock > 0 ? 'warning' : 'danger') }}">
                            {{ $product->stock }}
                        </span>
                    </td>
                    <td>
                        <span class="ui-badge bg-info">
                            {{ count($product->images ?? []) }} images
                        </span>
                    </td>
                    <td>
                        <span class="ui-badge bg-{{ $product->is_active ? 'success' : 'danger' }}">
                            {{ $product->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if($product->is_featured)
                            <span class="ui-badge bg-warning">Featured</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.products.edit', $product) }}" aria-label="Edit" class="ui-button ui-small ui-warning">
                            <span aria-hidden="true">✎</span>
                        </a>
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline-block">
                            @csrf @method('DELETE')
                            <button type="submit" aria-label="Delete" class="ui-button ui-small ui-danger" onclick="return confirm('Delete this product?')">
                                <span aria-hidden="true">×</span>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center">No products found</td>
                </tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $products->links() }}
    </div>
</div>
@endsection