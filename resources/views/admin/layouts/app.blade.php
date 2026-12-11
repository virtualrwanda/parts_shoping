<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f8fafc">
@include('shop.partials.favicon')
<title>@yield('title', 'Dashboard') | PSS Command</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])

</head>
<body class="admin-shell bg-slate-50 font-sans text-slate-700 antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-cyan-700 focus:p-4 focus:text-white">Skip to content</a>
<div class="min-h-screen lg:grid lg:grid-cols-[248px_1fr]">
<aside class="admin-sidebar sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-slate-300 bg-white px-4 py-3 lg:items-stretch lg:justify-start lg:px-5 lg:py-6 lg:sticky lg:top-0 lg:flex lg:h-screen lg:overflow-y-auto lg:flex-col lg:border-b-0 lg:border-r">
<a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 text-slate-900 no-underline">@include('shop.partials.brand', ['logoClass' => 'admin-brand-logo'])<span class="text-sm font-semibold text-slate-700">Admin<br><span class="text-xs font-normal">workspace</span></span></a>
<details class="mobile-admin-menu lg:hidden"><summary class="min-h-11 cursor-pointer list-none rounded-xl border border-slate-300 px-3 py-3 text-sm font-medium">Menu <span class="float-right text-cyan-700">＋</span></summary><nav aria-label="Mobile administration" class="absolute inset-x-0 top-full grid max-h-[75dvh] gap-1 overflow-y-auto border-b border-slate-300 bg-white p-4 shadow-xl">@include('admin.layouts.navigation')<div class="mt-3 border-t border-slate-300 pt-3"><p class="truncate px-3 text-sm font-medium">{{ auth()->user()->name }}</p><div class="flex items-center justify-between gap-3 px-3"><a href="{{ route('shop.home') }}" class="py-3 text-sm text-cyan-700">Open storefront</a><form method="post" action="{{ route('logout') }}">@csrf<button class="min-h-11 px-3 text-sm text-slate-600">Log out</button></form></div></div></nav></details>
<nav aria-label="Administration" class="mt-6 hidden space-y-1 lg:block"><p class="mb-4 px-3 text-xs font-semibold tracking-[.2em] text-slate-600">WORKSPACE</p>@include('admin.layouts.navigation')</nav>
<div class="sidebar-promo mt-auto hidden pt-5 lg:block"><div class="rounded-2xl border border-cyan-300/15 bg-gradient-to-br from-cyan-300/10 to-transparent p-4"><span class="text-sm font-medium text-cyan-700">Your business, connected.</span><p class="mt-2 text-sm leading-5 text-slate-600">Manage your store, inventory and fulfillment in one place.</p><a class="mt-4 block text-sm font-semibold text-cyan-700" href="{{ route('shop.home') }}">Open storefront ↗</a></div></div>
<div class="mt-6 hidden items-center gap-3 border-t lg:flex border-slate-300 pt-5"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-violet-400/15 text-sm font-bold text-violet-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p><p class="text-xs tracking-wide text-slate-600">{{ auth()->user()->isSuperAdmin() ? 'SUPER ADMIN' : 'ADMINISTRATOR' }}</p></div><form method="post" action="{{ route('logout') }}">@csrf<button aria-label="Log out" title="Log out" class="rounded-lg p-2 text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">↪</button></form></div>
</aside>
<div class="min-w-0"><header class="flex min-h-14 flex-wrap py-3 items-center justify-between gap-4 border-b border-slate-300 px-4 sm:px-9"><div class="text-sm text-slate-600">Workspace <span class="mx-3 text-slate-300">/</span> <span class="text-slate-700">@yield('title', 'Dashboard')</span></div><div class="flex items-center gap-4"><span class="hidden text-sm text-slate-600 sm:block">{{ now()->format('D, d M Y') }}</span><span class="rounded-full border border-emerald-400/20 bg-emerald-400/5 px-3 py-1.5 text-xs font-medium text-emerald-700"><span class="mr-1">●</span> Admin workspace</span><form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:border-cyan-700 hover:bg-cyan-50">Log out</button></form></div></header>
<main id="main" class="min-w-0 p-4 sm:p-6">@if(session('success'))<div role="status" class="mb-6 rounded-xl border border-emerald-400/20 bg-emerald-400/10 p-4 text-sm text-emerald-700">{{ session('success') }}</div>@endif
@if($errors->any())<div role="alert" class="mb-6 rounded-xl border border-rose-400/20 bg-rose-400/10 p-4 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
<div class="{{ request()->routeIs('admin.dashboard') ? '' : 'admin-pages' }}">@yield('content')</div></main>
</div></div>

</body></html>
