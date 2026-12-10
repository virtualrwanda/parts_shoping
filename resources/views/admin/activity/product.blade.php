@extends('admin.layouts.app')
@section('title', 'Product Activity')
@section('content')
<h1>Activity: {{ $product->name }}</h1>
<a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary">Back to product</a>
@include('admin.products.partials.history')
@endsection
