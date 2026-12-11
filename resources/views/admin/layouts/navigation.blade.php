@php
$links = [
 ['admin.hero-slides.index', 'Landing page banners', '▧', 'admin.hero-slides.*'],
 ['admin.machines.index', 'Rental machines', '◇', 'admin.machines.*'],
 ['admin.visitors.index', 'Visitor statistics', '◷', 'admin.visitors.*'],
 ['admin.dashboard', 'Overview', '◈', 'admin.dashboard'],
 ['admin.orders.index', 'Orders', '▤', 'admin.orders.*'],
 ['admin.products.index', 'Inventory', '◇', 'admin.products.*'],
 ['admin.categories.index', 'Categories', '⊞', 'admin.categories.*'],
 ['admin.equipment.index', 'Equipment bookings', '⌁', 'admin.equipment.*'],
 ['admin.quotes.index', 'Wholesale quotes', '▱', 'admin.quotes.*'],
 ['admin.coupons.index', 'Discount codes', '✧', 'admin.coupons.*'],
 ['admin.support.index', 'Help & returns', '◎', 'admin.support.*'],
 ['admin.activity.index', 'Activity logs', '◷', 'admin.activity.*'],
];
if (auth()->user()->isSuperAdmin()) {
    $links[] = ['admin.email.edit', 'Email & newsletters', '✉', 'admin.email.*'];
    $links[] = ['admin.payments.edit', 'Payment settings', '◇', 'admin.payments.*'];
    $links[] = ['admin.administrators.index', 'Administrators', '⊞', 'admin.administrators.*'];
}
@endphp
@foreach($links as [$route, $label, $icon, $pattern])
<a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif class="group flex items-center gap-3 rounded-xl border px-3 py-3 text-[13px] no-underline transition {{ request()->routeIs($pattern) ? 'border-cyan-300/15 bg-cyan-300/10 text-cyan-700' : 'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><span aria-hidden="true" class="w-5 text-center text-lg {{ request()->routeIs($pattern) ? 'text-cyan-700' : 'text-slate-600 group-hover:text-cyan-700' }}">{{ $icon }}</span>{{ $label }}@if(request()->routeIs($pattern))<span class="ml-auto h-1.5 w-1.5 rounded-full bg-cyan-700 shadow-sm"></span>@endif</a>
@endforeach
