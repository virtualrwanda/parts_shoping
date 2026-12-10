@extends('admin.layouts.app')
@section('title', 'Add Product')
@section('content')
<h1>Add product</h1>
<div class="card"><div class="card-body">
<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
@csrf
@include('admin.products.partials.form')
</form></div></div>
@endsection