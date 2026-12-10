@extends('shop.layout')
@section('title', 'Compare products | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<span class="eyebrow">Make an informed choice</span><h1>Compare essentials.</h1>
@if($products->isEmpty())<div class="empty"><p>Add up to four products from their detail pages.</p><a class="button" href="{{ route('shop.home') }}">Browse products</a></div>@else
<div class="table-scroll panel"><table class="comparison-table"><thead><tr><th>Product</th>@foreach($products as $product)<th><a href="{{ route('shop.product', $product) }}">{{ $product->name }}</a></th>@endforeach</tr></thead><tbody>
<tr><th>Image</th>@foreach($products as $product)<td><img src="{{ $product->primary_image }}" alt="{{ $product->name }}" width="140" height="120" style="object-fit:contain"></td>@endforeach</tr>
<tr><th>Price</th>@foreach($products as $product)<td>{{ \App\Support\Money::format($product->sale_price ?? $product->price) }}</td>@endforeach</tr>
<tr><th>Availability</th>@foreach($products as $product)<td>{{ $product->type === 'service' ? 'Available to book' : ($product->stock > 0 ? 'In stock' : 'Out of stock') }}</td>@endforeach</tr>
<tr><th>Description</th>@foreach($products as $product)<td>{{ strip_tags($product->description) }}</td>@endforeach</tr>
@foreach($products->flatMap(fn ($product) => array_keys($product->specifications ?? []))->unique() as $key)<tr><th>{{ $key }}</th>@foreach($products as $product)<td>{{ is_array($product->specifications[$key] ?? null) ? json_encode($product->specifications[$key]) : ($product->specifications[$key] ?? '—') }}</td>@endforeach</tr>@endforeach
<tr><th>Selection</th>@foreach($products as $product)<td><form method="POST" action="{{ route('compare.remove', $product) }}">@csrf @method('DELETE')<button class="small">Remove</button></form></td>@endforeach</tr>
</tbody></table></div>@endif
@endsection
