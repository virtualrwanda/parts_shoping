<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index()
    {
        $logs = ActivityLog::with('user')
            ->latest()
            ->paginate(50);

        return view('admin.activity.index', compact('logs'));
    }

    public function productLogs($productId)
    {
        $product = Product::findOrFail($productId);
        $logs = $product->activityLogs()->with('user')->latest()->paginate(30);
        
        return view('admin.activity.product', compact('product', 'logs'));
    }

    public function recent()
    {
        $recentActivities = ActivityLog::with('user')
            ->latest()
            ->limit(10)
            ->get();

        return response()->json($recentActivities);
    }

    public function clearOld()
    {
        $cutoff = now()->subMonths(6);
        ActivityLog::where('created_at', '<', $cutoff)->delete();

        return back()->with('success', 'Old activity logs cleared.');
    }
}