<?php

namespace App\Http\Middleware;

use App\Models\PaymentSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ApplyPaymentSettings
{
    public function handle(Request $request, Closure $next)
    {
        if (!Schema::hasTable('payment_settings')) return $next($request);
        $settings = PaymentSetting::find(1)?->configuration;
        // Restore request-local overrides for long-running workers and test processes.
        $original = [];
        foreach ($settings ?? [] as $key => $value) {
            if (!in_array($key, self::allowedKeys(), true)) continue;
            $original[$key] = config($key);
            config([$key => $value]);
        }
        try {
            return $next($request);
        } finally {
            config($original);
        }
    }

    public static function allowedKeys(): array
    {
        return ['shop.payment_methods', 'pawapay.enabled', 'pawapay.base_url', 'pawapay.api_token',
            'momo.enabled', 'momo.base_url', 'momo.environment', 'momo.currency',
            'momo.api_user', 'momo.api_key', 'momo.subscription_key'];
    }
}
