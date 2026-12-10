<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Momo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MomoController extends Controller
{
    public function pay(Request $request, Order $order, Momo $momo)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless(Momo::available(), 503, 'MTN MoMo is not configured yet.');
        $phone = $request->validate(['phone' => ['required', 'regex:/^(?:\+?250|0)7[89][0-9]{7}$/']])['phone'];
        $phone = '250'.substr($phone, -9);
        $send = DB::transaction(function () use ($order, $phone) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_method !== 'mtn_momo' || $locked->status === 'cancelled' || $locked->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['payment' => 'This order cannot accept a new payment.']);
            }
            // Never resend after an ambiguous timeout; reconcile the same reference instead.
            if ($locked->momo_reference) { return false; }
            $locked->update(['momo_reference' => (string) Str::uuid(), 'momo_phone' => $phone, 'momo_status' => 'PENDING']);
            return true;
        });
        if ($send) {
            try { $momo->requestPayment($order->fresh()); }
            catch (\Throwable $e) {
                return back()->with('error', 'We could not confirm the payment request. Check payment status before trying anything else; do not send a second payment.');
            }
        }
        return back()->with('success', 'Approve the request on your MTN phone, then check payment status. Never enter your MoMo PIN on this website.');
    }

    public function check(Request $request, Order $order, Momo $momo)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless(Momo::available() && $order->momo_reference, 404);
        try { $result = $momo->status($order); }
        catch (\Throwable $e) { return back()->with('error', 'Payment status is temporarily unavailable. Please check again later.'); }
        $valid = ($result['externalId'] ?? null) === $order->order_number
            && ($result['currency'] ?? null) === 'RWF'
            && is_numeric($result['amount'] ?? null)
            && abs((float) $result['amount'] - (float) $order->total) < 0.001
            && ($result['payer']['partyId'] ?? null) === $order->momo_phone;
        if (!$valid) { return back()->with('error', 'Payment details could not be verified. Please contact the shop.'); }
        DB::transaction(function () use ($order, $result) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_status !== 'unpaid') { return; }
            $status = $result['status'] ?? 'PENDING';
            if (in_array($status, ['PENDING', 'SUCCESSFUL', 'FAILED'], true)) {
                $locked->update(['momo_status' => $status, 'payment_status' => $status === 'SUCCESSFUL' ? 'paid' : 'unpaid']);
            }
        });
        return back()->with('success', 'Payment status checked.');
    }
}
