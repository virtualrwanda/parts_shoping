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

        return view('admin.dashboard.index', $data);
    }
}