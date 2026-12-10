@extends('shop.layout')
@section('title', 'Wishlist | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<span class="eyebrow">Save it for your next project</span><h1>Your wishlist.</h1><div class="grid">@forelse($products as $item)<div>@include('shop.partials.product-card')<form action="{{ route('wishlist.remove', $item) }}" method="POST" class="section-gap">@csrf @method('DELETE')<button class="small">Remove saved item</button></form></div>@empty<div class="empty"><p>Your wishlist is empty.</p><a class="button" href="{{ route('shop.home') }}">Explore the shop</a></div>@endforelse</div>{{ $products->links() }}
@endsection
