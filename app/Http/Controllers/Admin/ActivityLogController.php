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
    public function index(Request $request)
    {
        return \App\Support\AdminListing::render($request, ActivityLog::with('user'), 'admin.activity.index', 'logs',
            ['description', 'model_type', 'user.name'],
            ['created_at' => 'Event date', 'action' => 'Action', 'model_type' => 'Record type'],
            ['ID' => fn ($l) => $l->id, 'User' => fn ($l) => $l->user?->name ?? 'System',
             'Action' => fn ($l) => $l->action, 'Model' => fn ($l) => $l->model_type,
             'Record ID' => fn ($l) => $l->model_id, 'Description' => fn ($l) => $l->description,
             'Date' => fn ($l) => $l->created_at->toDateTimeString()],
            ['field' => 'action', 'label' => 'Action', 'options' => ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']]);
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