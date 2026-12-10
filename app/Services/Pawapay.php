<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

class Pawapay
{
    public static function available(): bool
    {
        $url = rtrim((string) config('pawapay.base_url'), '/');
        return config('pawapay.enabled') && filled(config('pawapay.api_token'))
            && in_array($url, ['https://api.pawapay.io', 'https://api.sandbox.pawapay.io'], true)
            && (!app()->environment('production') || $url === 'https://api.pawapay.io');
    }

    private function client()
    {
        return Http::timeout(25)->connectTimeout(10)->acceptJson()
            ->withToken(config('pawapay.api_token'))->withoutRedirecting();
    }

    public function requestPayment(Order $order): string
    {
        $response = $this->client()->post(rtrim(config('pawapay.base_url'), '/').'/v2/deposits', [
            'depositId' => $order->pawapay_deposit_id,
            'amount' => number_format((float) $order->total, 0, '.', ''),
            'currency' => 'RWF',
            'payer' => ['type' => 'MMO', 'accountDetails' => [
                'phoneNumber' => $order->pawapay_phone, 'provider' => $order->pawapay_provider,
            ]],
        ])->throw();
        $status = $response->json('status');
        if ($response->json('depositId') !== $order->pawapay_deposit_id || !in_array($status, ['ACCEPTED', 'REJECTED', 'DUPLICATE_IGNORED'], true)) {
            throw new \RuntimeException('Unconfirmed payment request.');
        }
        return $status;
    }

    public function status(Order $order): ?array
    {
        $response = $this->client()->get(rtrim(config('pawapay.base_url'), '/').'/v2/deposits/'.$order->pawapay_deposit_id)->throw();
        if ($response->json('status') === 'NOT_FOUND') { return null; }
        if ($response->json('status') !== 'FOUND' || !is_array($response->json('data'))) {
            throw new \RuntimeException('Invalid payment status response.');
        }
        return $response->json('data');
    }
}
