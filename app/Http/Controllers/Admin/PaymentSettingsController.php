<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentSetting;
use App\Services\Momo;
use App\Services\Pawapay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentSettingsController extends Controller
{
    public const MOMO_HOSTS = ['https://proxy.momoapi.mtn.com', 'https://momoapi.momo.africa'];

    public function edit()
    {
        return response()->view('admin.payments.settings', [
            'cashEnabled' => array_key_exists('cash_on_delivery', config('shop.payment_methods', [])),
            'pawapayEnabled' => (bool) config('pawapay.enabled'),
            'pawapayMode' => config('pawapay.base_url') === 'https://api.pawapay.io' ? 'live' : 'sandbox',
            'pawapayReady' => Pawapay::available(), 'momoReady' => Momo::available(),
            'momoEnabled' => (bool) config('momo.enabled'),
            'momoMode' => config('momo.environment') === 'sandbox' ? 'sandbox' : 'live',
            'momoHost' => in_array(config('momo.base_url'), self::MOMO_HOSTS, true) ? config('momo.base_url') : self::MOMO_HOSTS[0],
            'credentials' => [
                'pawapay_token' => filled(config('pawapay.api_token')), 'momo_user' => filled(config('momo.api_user')),
                'momo_key' => filled(config('momo.api_key')), 'momo_subscription' => filled(config('momo.subscription_key')),
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'cash_enabled' => 'required|boolean', 'pawapay_enabled' => 'required|boolean', 'momo_enabled' => 'required|boolean',
            'pawapay_mode' => ['required', Rule::in(['sandbox', 'live'])],
            'momo_mode' => ['required', Rule::in(['sandbox', 'live'])],
            'momo_host' => ['required', Rule::in(self::MOMO_HOSTS)],
            'pawapay_token' => 'nullable|string|max:4096', 'momo_user' => 'nullable|string|max:255',
            'momo_key' => 'nullable|string|max:4096', 'momo_subscription' => 'nullable|string|max:4096',
        ]);
        DB::transaction(function () use ($request, $data) {
            $record = PaymentSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $settings = $record->configuration ?? [];
            foreach (['pawapay_token' => 'pawapay.api_token', 'momo_user' => 'momo.api_user',
                'momo_key' => 'momo.api_key', 'momo_subscription' => 'momo.subscription_key'] as $field => $key) {
                $settings[$key] = filled($data[$field] ?? null) ? $data[$field] : ($settings[$key] ?? config($key));
            }
            $settings['pawapay.enabled'] = $request->boolean('pawapay_enabled');
            $settings['pawapay.base_url'] = $data['pawapay_mode'] === 'live' ? 'https://api.pawapay.io' : 'https://api.sandbox.pawapay.io';
            $settings['momo.enabled'] = $request->boolean('momo_enabled');
            $settings['momo.base_url'] = $data['momo_mode'] === 'live' ? $data['momo_host'] : 'https://sandbox.momodeveloper.mtn.com';
            $settings['momo.environment'] = $data['momo_mode'] === 'live' ? 'mtnrwanda' : 'sandbox';
            $settings['momo.currency'] = $data['momo_mode'] === 'live' ? 'RWF' : 'EUR';
            $settings['shop.payment_methods'] = $request->boolean('cash_enabled') ? ['cash_on_delivery' => 'Cash on delivery'] : [];
            $errors = [];
            if ($settings['pawapay.enabled'] && blank($settings['pawapay.api_token'])) $errors['pawapay_token'] = 'Enter a pawaPay API token before enabling it.';
            foreach (['momo.api_user' => 'momo_user', 'momo.api_key' => 'momo_key', 'momo.subscription_key' => 'momo_subscription'] as $key => $field) {
                if ($settings['momo.enabled'] && blank($settings[$key])) $errors[$field] = 'This credential is required before enabling MTN MoMo.';
            }
            if (app()->environment('production')) {
                foreach (['pawapay', 'momo'] as $provider) {
                    if ($settings[$provider.'.enabled'] && $data[$provider.'_mode'] !== 'live') $errors[$provider.'_mode'] = 'Use live mode for enabled providers in production.';
                }
            }
            $online = ($settings['pawapay.enabled'] && filled($settings['pawapay.api_token']))
                || ($settings['momo.enabled'] && $data['momo_mode'] === 'live' && filled($settings['momo.api_user']) && filled($settings['momo.api_key']) && filled($settings['momo.subscription_key']));
            if (!$request->boolean('cash_enabled') && !$online) $errors['cash_enabled'] = 'Keep at least one usable checkout payment method enabled.';
            if ($errors) throw ValidationException::withMessages($errors);
            $record->configuration = $settings;
            $record->updated_by = $request->user()->id;
            $record->save();
            ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'updated',
                'model_type' => PaymentSetting::class, 'model_id' => 1,
                'description' => 'Updated payment provider settings.', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
        });
        return redirect()->route('admin.payments.edit')->with('success', 'Payment settings saved. Checkout uses the updated configuration.');
    }
}
