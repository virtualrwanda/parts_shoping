<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $data = [
            'totalProducts' => Product::count(),
            'totalOrders' => Order::count(),
            'totalRevenue' => Order::where('status', 'delivered')->sum('total'),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'recentOrders' => Order::with('user')->latest()->take(5)->get(),
        ];

        $months = collect(range(5, 0))->map(fn ($offset) => now()->startOfMonth()->subMonths($offset));
        $delivered = Order::where('status', 'delivered')->where('created_at', '>=', $months->first())->get(['total', 'created_at']);
        $data['monthlyRevenue'] = $months->map(fn ($month) => [
            'label' => $month->format('M'),
            'total' => (float) $delivered->filter(fn ($order) => $order->created_at->format('Y-m') === $month->format('Y-m'))->sum('total'),
        ]);
        $data['categories'] = Category::withCount('products')->orderByDesc('products_count')->get();
        $data['pendingOrders'] = Order::where('status', 'pending')->count();
        $data['lowStock'] = Product::where('stock', '<=', 5)->count();
        $data['orderStatuses'] = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $traffic = \Illuminate\Support\Facades\DB::table('daily_visitors')->where('day', now(config('analytics.timezone'))->toDateString());
        $data['todayVisitors'] = (clone $traffic)->count();
        $data['todayPageViews'] = (clone $traffic)->sum('page_views');

        return view('admin.dashboard.index', $data);
    }
}
