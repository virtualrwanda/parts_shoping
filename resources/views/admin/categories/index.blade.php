@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-4">
    <h1>Categories</h1>
    <a href="{{ route('admin.categories.create') }}" class="ui-button ui-primary">
        <span aria-hidden="true">+</span> Add Category
    </a>
</div>

@if(session('success'))
<div class="ui-alert ui-alert-success">{{ session('success') }}</div>
@endif

@include('admin.layouts.report')
<div class="ui-panel">
    <div class="ui-panel-body">
        <div class="ui-table-scroll">
            <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Type</th>
                        <th>Parent</th>
                        <th>Order</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                    <tr>
                        <td>{{ $category->id }}</td>
                        <td>
                            @if($category->icon)
                                <span aria-hidden="true">◇</span>
                            @endif
                            <strong>{{ $category->name }}</strong>
                        </td>
                        <td><code>{{ $category->slug }}</code></td>
                        <td>
                            <span class="ui-badge bg-{{ $category->type == 'product' ? 'primary' : 'info' }}">
                                {{ ucfirst($category->type) }}
                            </span>
                        </td>
                        <td>{{ $category->parent->name ?? 'None' }}</td>
                        <td>{{ $category->order }}</td>
                        <td>
                            <span class="ui-badge bg-secondary">
                                {{ $category->products_count }} products
                            </span>
                        </td>
                        <td>
                            <span class="ui-badge bg-{{ $category->is_active ? 'success' : 'danger' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit" class="ui-button ui-small ui-warning">
                                <span aria-hidden="true">✎</span>
                            </a>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline-block">
                                @csrf @method('DELETE')
                                <button type="submit" aria-label="Delete" class="ui-button ui-small ui-danger" onclick="return confirm('Delete this category? All subcategories/products might be affected.')">
                                    <span aria-hidden="true">×</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center">No categories found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
        {{ $categories->links() }}
    </div>
</div>
@endsection
