<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b20"><meta name="description" content="Shop vehicle parts and construction essentials in Rwanda. Discover your next upgrade with PSS AUTO AND CONSTRUCTION GROUP LTD.">
<title>@yield('title', 'PSS AUTO AND CONSTRUCTION GROUP LTD | Parts, building & care')</title>
<link rel="stylesheet" href="{{ asset('css/shop.css') }}?v=5">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="topbar"><span><i class="status-dot" aria-hidden="true"></i> YOUR NEXT PROJECT STARTS HERE</span><span>Rwanda <b>/</b> All prices in RWF</span></div>
<header class="site-header">
<a class="brand" href="{{ route('shop.home') }}" aria-label="PSS AUTO AND CONSTRUCTION GROUP LTD home">@include('shop.partials.brand')</a>
<form role="search" class="search menu-search" method="GET" action="{{ route('shop.home') }}#shop"><input type="hidden" name="category" value="{{ request('category') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg><input name="q" value="{{ request('q') }}" aria-label="Search products" placeholder="Find your next essential..."><button aria-label="Search products">→</button></form>
<nav aria-label="Main navigation"><a href="{{ route('equipment.index') }}">Book equipment</a>
<a class="extra-nav" href="{{ route('compare') }}">Compare</a><a class="nav-shop {{ request()->routeIs('shop.home') ? 'active' : '' }}" href="{{ route('shop.home') }}#shop">Discover</a>
@auth
<a href="{{ route('account') }}">Account</a><a class="{{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">My orders</a>
@if(auth()->user()->role === 'admin')<a href="{{ route('admin.dashboard') }}">Admin</a>@endif
@else
<a href="{{ route('login') }}">Log in</a>
@endauth
<a class="cart-link" href="{{ route('cart') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/></svg><span>Cart</span><b>{{ array_sum(session('cart', [])) }}</b></a>
@auth
<form action="{{ route('logout') }}" method="POST">@csrf<button class="text-button">Log out</button></form>
@else
<a class="button small signup-link" href="{{ route('register') }}">Join PSS AUTO AND CONSTRUCTION GROUP LTD <span aria-hidden="true">↗</span></a>
@endauth
</nav>
</header>
<main id="main-content">
@if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="notice error" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
<footer>
<div class="footer-main"><div><a class="brand" href="{{ route('shop.home') }}">@include('shop.partials.brand')</a><p>For the road ahead.<br>And everything you build along the way.</p></div><div class="footer-links"><a href="{{ route('support.index') }}">Help &amp; returns</a><a href="{{ route('wishlist') }}">Wishlist</a><a href="{{ route('quotes.index') }}">Wholesale quotes</a><a href="{{ route('account') }}">My account</a><span class="eyebrow">Explore</span><a href="{{ route('shop.home') }}#shop">Shop all essentials</a><a href="{{ route('orders.index') }}">Track your orders</a><a href="{{ route('cart') }}">Your shopping cart</a></div><div class="footer-note"><span class="eyebrow">Made for your next move</span><h2>Good things.<br>Great possibilities.</h2><span>Vehicle parts / Construction</span></div></div>
<div class="footer-bottom"><span>&copy; {{ date('Y') }} PSS AUTO AND CONSTRUCTION GROUP LTD. Keep moving forward.</span><span>Rwanda &nbsp; / &nbsp; RWF &nbsp; / &nbsp; Cash on delivery</span></div>
</footer>
</body>
</html>