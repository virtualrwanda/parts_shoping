<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

class Momo
{
    public static function available(): bool
    {
        return config('momo.enabled') && config('momo.api_user') && config('momo.api_key')
            && config('momo.subscription_key') && config('momo.currency') === 'RWF'
            && config('momo.environment') !== 'sandbox'
            && str_starts_with((string) config('momo.base_url'), 'https://');
    }

    private function client()
    {
        $response = Http::timeout(20)->connectTimeout(10)
            ->withBasicAuth(config('momo.api_user'), config('momo.api_key'))
            ->withHeaders(['Ocp-Apim-Subscription-Key' => config('momo.subscription_key'), 'X-Target-Environment' => config('momo.environment')])->withoutRedirecting()
            ->post(rtrim(config('momo.base_url'), '/').'/collection/token/');
        $response->throw();
        $token = $response->json('access_token');
        if (!$token) { throw new \RuntimeException('Payment authentication unavailable.'); }
        return Http::timeout(20)->connectTimeout(10)->acceptJson()->withoutRedirecting()->withToken($token)->withHeaders([
            'Ocp-Apim-Subscription-Key' => config('momo.subscription_key'),
            'X-Target-Environment' => config('momo.environment'),
        ]);
    }

    public function requestPayment(Order $order): void
    {
        $response = $this->client()->withHeaders(['X-Reference-Id' => $order->momo_reference])
            ->post(rtrim(config('momo.base_url'), '/').'/collection/v1_0/requesttopay', [
                'amount' => number_format((float) $order->total, 0, '.', ''), 'currency' => 'RWF',
                'externalId' => $order->order_number,
                'payer' => ['partyIdType' => 'MSISDN', 'partyId' => $order->momo_phone],
                'payerMessage' => 'PSS AUTO AND CONSTRUCTION GROUP LTD order payment', 'payeeNote' => $order->order_number,
            ]);
        if ($response->status() !== 202) { throw new \RuntimeException('Payment request could not be confirmed.'); }
    }

    public function status(Order $order): array
    {
        return $this->client()->get(rtrim(config('momo.base_url'), '/').'/collection/v1_0/requesttopay/'.$order->momo_reference)
            ->throw()->json();
    }
}
