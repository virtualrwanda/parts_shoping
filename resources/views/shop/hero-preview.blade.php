@extends('shop.layout')
@section('title', 'Banner preview | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<p class="notice">Private banner preview. <a href="{{ route('admin.hero-slides.index') }}">Return to banner management</a></p>
@include('shop.partials.hero')
@endsection
