<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index() { $coupons = Coupon::latest()->paginate(20); return view('admin.coupons', compact('coupons')); }
    public function store(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate(['code' => 'required|alpha_dash:ascii|max:40|unique:coupons,code',
            'amount' => 'required|integer|min:1|max:100000000', 'minimum_subtotal' => 'required|integer|min:0|max:100000000',
            'usage_limit' => 'required|integer|min:1|max:1000000', 'expires_at' => 'required|date|after:now']);
        Coupon::create($data + ['is_active' => true]);
        return back()->with('success', 'Discount code created.');
    }
    public function toggle(Coupon $coupon)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($coupon) {
            $locked = Coupon::lockForUpdate()->findOrFail($coupon->id);
            $locked->update(['is_active' => !$locked->is_active]);
        });
        return back()->with('success', 'Discount code updated.');
    }
}
