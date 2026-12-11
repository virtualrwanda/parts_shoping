@extends('admin.layouts.app')

@section('title', 'Edit Category')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-4">
    <h1>Edit Category: {{ $category->name }}</h1>
    <a href="{{ route('admin.categories.index') }}" class="ui-button ui-secondary">
        <span aria-hidden="true">←</span> Back to List
    </a>
</div>

<div class="ui-panel">
    <div class="ui-panel-body">
        <form action="{{ route('admin.categories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="ui-grid">
                <div class="md:col-span-6 mb-3">
                    <label for="name" class="ui-label">Category Name</label>
                    <input type="text" class="ui-input @error('name') ui-invalid @enderror" id="name" name="name" value="{{ old('name', $category->name) }}" required>
                    @error('name')
                        <div class="ui-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="md:col-span-6 mb-3">
                    <label for="type" class="ui-label">Type</label>
                    <select class="ui-input @error('type') ui-invalid @enderror" id="type" name="type" required>
                        <option value="product" {{ old('type', $category->type) == 'product' ? 'selected' : '' }}>Product</option>
                        <option value="service" {{ old('type', $category->type) == 'service' ? 'selected' : '' }}>Service</option>
                    </select>
                    @error('type')
                        <div class="ui-field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="ui-grid">
                <div class="md:col-span-6 mb-3">
                    <label for="parent_id" class="ui-label">Parent Category</label>
                    <select class="ui-input @error('parent_id') ui-invalid @enderror" id="parent_id" name="parent_id">
                        <option value="">None (Top Level Category)</option>
                        @foreach($parentCategories as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }} ({{ ucfirst($parent->type) }})
                            </option>
                        @endforeach
                    </select>
                    @error('parent_id')
                        <div class="ui-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="md:col-span-3 mb-3">
                    <label for="icon" class="ui-label">FontAwesome Icon Class</label>
                    <input type="text" class="ui-input @error('icon') ui-invalid @enderror" id="icon" name="icon" placeholder="e.g. fa-car" value="{{ old('icon', $category->icon) }}">
                    @error('icon')
                        <div class="ui-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="md:col-span-3 mb-3">
                    <label for="order" class="ui-label">Display Order</label>
                    <input type="number" class="ui-input @error('order') ui-invalid @enderror" id="order" name="order" value="{{ old('order', $category->order) }}" min="0">
                    @error('order')
                        <div class="ui-field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="ui-label">Description</label>
                <textarea class="ui-input @error('description') ui-invalid @enderror" id="description" name="description" rows="4">{{ old('description', $category->description) }}</textarea>
                @error('description')
                    <div class="ui-field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3 ui-check">
                <input type="checkbox" class="ui-checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                <label class="ui-check-label" for="is_active">Active (Visible in menus and search filters)</label>
            </div>

            <button type="submit" class="ui-button ui-primary">
                <span aria-hidden="true">✓</span> Update Category
            </button>
        </form>
    </div>
</div>
@endsection
