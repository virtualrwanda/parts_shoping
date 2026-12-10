@extends('shop.layout')
@section('title', $product->name.' | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<a class="muted" href="{{ route('shop.home') }}#shop">&larr; Back to shop</a>
<div class="columns product-detail">
<section><div class="detail-gallery">@foreach($product->image_urls as $url)<a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="{{ $product->name }} photo {{ $loop->iteration }}"></a>@endforeach</div></section>
<section class="panel"><span class="eyebrow">{{ $product->category->name ?? 'PSS AUTO AND CONSTRUCTION GROUP LTD essentials' }}</span><h1>{{ $product->name }}</h1>
<p class="badge">{{ $product->type === 'service' ? 'Available to book' : ($product->stock > 0 ? 'In stock' : 'Out of stock') }}</p>
<p><a href="#reviews">{{ $product->reviews_count ? number_format($product->reviews_avg_rating, 1).' / 5' : 'No ratings yet' }} &middot; {{ $product->reviews_count }} reviews</a></p>
<div class="price">{{ \App\Support\Money::format($product->sale_price ?? $product->price) }}</div><p class="muted">SKU: {{ $product->sku }}</p><p class="description-full">{{ strip_tags($product->description) }}</p>
<form action="{{ route('cart.add', $product) }}" method="POST">@csrf<label for="quantity">Quantity</label><input id="quantity" name="quantity" type="number" value="1" min="1" max="99" required><button @disabled($product->type !== 'service' && $product->stock < 1)>Add to cart</button></form>
<div class="action-row"><form method="POST" action="{{ $saved ? route('wishlist.remove', $product) : route('wishlist.add', $product) }}">@csrf @if($saved) @method('DELETE') @endif<button class="small">{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}</button></form><form method="POST" action="{{ route('compare.add', $product) }}">@csrf<button class="small">Compare</button></form></div>
<a class="button small" href="{{ route('quotes.create', ['product' => $product->id]) }}">Buying in bulk? Request a quote</a>
</section></div>
@if($product->specifications)<section class="panel section-gap"><h2>Specifications</h2>@foreach($product->specifications as $key => $value)<div class="summary-line"><strong>{{ $key }}</strong><span>{{ is_array($value) ? implode(', ', $value) : $value }}</span></div>@endforeach</section>@endif
<section id="reviews" class="panel section-gap"><h2>Customer reviews</h2><p class="muted">Only customers with a delivered purchase can post a review.</p>
@forelse($reviews as $review)<article class="review"><span class="badge">{{ $review->rating }} / 5 &middot; Verified purchase</span><h3>{{ $review->title }}</h3><p>{{ $review->body }}</p><span class="muted">{{ Str::before($review->user->name, ' ') }} &middot; {{ $review->created_at->format('d M Y') }}</span></article>@empty<p>No reviews yet.</p>@endforelse{{ $reviews->links() }}
@if($canReview)<form method="POST" action="{{ route('reviews.store', $product) }}">@csrf<h3>Share your experience</h3><label for="rating">Rating</label><select id="rating" name="rating" required>@foreach(range(5, 1) as $rating)<option value="{{ $rating }}">{{ $rating }} / 5</option>@endforeach</select><label for="review-title">Title</label><input id="review-title" name="title" maxlength="120" required value="{{ old('title') }}"><label for="review-body">Review</label><textarea id="review-body" name="body" minlength="10" maxlength="3000" required>{{ old('body') }}</textarea><button>Save review</button></form>@endif
</section>
@if($related->isNotEmpty())<section class="section-gap"><h2>You may also need</h2><div class="grid">@foreach($related as $item)@include('shop.partials.product-card')@endforeach</div></section>@endif
@if($recent->isNotEmpty())<section class="section-gap"><h2>Recently viewed</h2><div class="grid">@foreach($recent as $item)@include('shop.partials.product-card')@endforeach</div></section>@endif
@endsection
