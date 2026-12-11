<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b20">
@include('shop.partials.favicon')
@include('shop.partials.seo')
<title>{{ trim($__env->yieldContent('title', \App\Support\Seo::metadata(request())['title'])) }}</title>
<link rel="stylesheet" href="{{ asset('css/shop.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v=7"><script src="{{ asset('js/storefront.js') }}?v=1" defer></script></head>
<body class="storefront-ui {{ request()->routeIs('shop.home') && count(request()->query()) ? 'catalog-results-page' : '' }}">
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="topbar"><span><i class="status-dot" aria-hidden="true"></i> YOUR NEXT PROJECT STARTS HERE</span><span>Rwanda <b>/</b> All prices in RWF</span></div>
@include('shop.partials.header')
<main id="main-content">
@if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="notice error" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
<footer>
@include('shop.partials.newsletter')
<div class="footer-main"><div><a class="brand" href="{{ route('shop.home') }}">@include('shop.partials.brand')</a><p>For the road ahead.<br>And everything you build along the way.</p></div><div class="footer-links"><a href="{{ route('support.index') }}">Help &amp; returns</a><a href="{{ route('wishlist') }}">Wishlist</a><a href="{{ route('quotes.index') }}">Wholesale quotes</a><a href="{{ route('account') }}">My account</a><span class="eyebrow">Explore</span><a href="{{ route('shop.home') }}#shop">Shop all essentials</a><a href="{{ route('orders.index') }}">Track your orders</a><a href="{{ route('cart') }}">Your shopping cart</a></div><div class="footer-note"><span class="eyebrow">Made for your next move</span><h2>Good things.<br>Great possibilities.</h2><span>Vehicle parts / Construction</span></div></div>
<div class="footer-bottom"><span>&copy; {{ date('Y') }} PSS AUTO AND CONSTRUCTION GROUP LTD. Keep moving forward.</span><span>Rwanda &nbsp; / &nbsp; RWF &nbsp; / &nbsp; {{ implode(' / ', \App\Http\Controllers\ShopController::paymentMethods()) }}</span></div>
</footer>
</body>
</html>
