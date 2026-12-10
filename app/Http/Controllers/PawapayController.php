<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Pawapay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PawapayController extends Controller
{
    public function pay(Request $request, Order $order, Pawapay $gateway)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless(Pawapay::available(), 503, 'pawaPay is not configured yet.');
        $phone = $request->validate(['phone' => ['required', 'regex:/^(?:\+?250|0)7[89][0-9]{7}$/']])['phone'];
        $phone = '250'.substr($phone, -9);
        $send = DB::transaction(function () use ($order, $phone) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_method !== 'pawapay' || $locked->status === 'cancelled' || $locked->payment_status !== 'unpaid' || $locked->total <= 0) {
                throw ValidationException::withMessages(['payment' => 'This order cannot accept a new payment.']);
            }
            if ($locked->pawapay_deposit_id) { return false; }
            $locked->update(['pawapay_deposit_id' => (string) Str::uuid(), 'pawapay_phone' => $phone,
                'pawapay_provider' => config('pawapay.provider'), 'pawapay_status' => 'PENDING']);
            return true;
        });
        if ($send) {
            try {
                $status = $gateway->requestPayment($order->fresh());
                if ($status === 'REJECTED') {
                    $order->update(['pawapay_status' => 'REJECTED']);
                    return back()->with('error', 'pawaPay could not accept this request. Contact the shop before making another payment.');
                }
            } catch (\Throwable $e) {
                return back()->with('error', 'We could not confirm the request. Check payment status before making another payment.');
            }
        }
        return back()->with('success', 'Approve the payment on your MTN phone, then check payment status. Never enter your PIN on this website.');
    }

    public function check(Request $request, Order $order, Pawapay $gateway)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless(Pawapay::available() && $order->payment_method === 'pawapay' && $order->pawapay_deposit_id, 404);
        try { $result = $gateway->status($order); }
        catch (\Throwable $e) { return back()->with('error', 'Payment status is temporarily unavailable. Please check again later.'); }
        if (!$result) { return back()->with('error', 'Payment has not been found yet. Check again later or contact the shop with your order number.'); }
        $valid = ($result['depositId'] ?? null) === $order->pawapay_deposit_id
            && ($result['currency'] ?? null) === 'RWF'
            && is_numeric($result['amount'] ?? null)
            && abs((float) $result['amount'] - (float) $order->total) < 0.001
            && ($result['payer']['accountDetails']['phoneNumber'] ?? null) === $order->pawapay_phone
            && ($result['payer']['accountDetails']['provider'] ?? null) === $order->pawapay_provider;
        if (!$valid) { return back()->with('error', 'Payment details could not be verified. Please contact the shop.'); }
        DB::transaction(function () use ($order, $result) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_status !== 'unpaid' || in_array($locked->pawapay_status, ['COMPLETED', 'FAILED', 'REJECTED'], true)) { return; }
            $status = $result['status'] ?? '';
            if (in_array($status, ['ACCEPTED', 'SUBMITTED', 'PENDING', 'COMPLETED', 'FAILED'], true)) {
                $locked->update(['pawapay_status' => $status, 'payment_status' => $status === 'COMPLETED' ? 'paid' : 'unpaid']);
            }
        });
        return back()->with('success', 'Payment status checked.');
    }
}
