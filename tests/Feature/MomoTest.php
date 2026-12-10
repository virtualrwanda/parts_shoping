<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MomoTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        config(['momo.enabled' => true, 'momo.api_user' => 'test-user', 'momo.api_key' => 'test-key',
            'momo.subscription_key' => 'test-subscription', 'momo.currency' => 'RWF',
            'momo.environment' => 'test-rwanda', 'momo.base_url' => 'https://momo.test']);
        $user = User::factory()->create();
        $this->actingAs($user);
        return Order::create(['user_id' => $user->id, 'subtotal' => 25000, 'tax' => 0, 'shipping' => 0,
            'total' => 25000, 'status' => 'pending', 'payment_status' => 'unpaid',
            'payment_method' => 'mtn_momo', 'shipping_address' => 'Kigali']);
    }

    public function test_momo_request_is_not_duplicated_and_success_is_verified(): void
    {
        $order = $this->order();
        Http::preventStrayRequests();
        Http::fake([
            'https://momo.test/collection/token/' => Http::response(['access_token' => 'token']),
            'https://momo.test/collection/v1_0/requesttopay' => Http::response(null, 202),
            'https://momo.test/collection/v1_0/requesttopay/*' => Http::response([
                'status' => 'SUCCESSFUL', 'externalId' => $order->order_number, 'amount' => '25000',
                'currency' => 'RWF', 'payer' => ['partyId' => '250781234567'],
            ]),
        ]);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Pay with MTN MoMo');
        $this->post('/orders/'.$order->id.'/momo', ['phone' => '0781234567'])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->post('/orders/'.$order->id.'/momo', ['phone' => '0781234567'])->assertSessionHasNoErrors();
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://momo.test/collection/v1_0/requesttopay'
            && $request['amount'] === '25000' && $request['currency'] === 'RWF'
            && $request['payer']['partyId'] === '250781234567');
        $this->post('/orders/'.$order->id.'/momo/status')->assertSessionHasNoErrors();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('SUCCESSFUL', $order->fresh()->momo_status);
        $this->actingAs(User::factory()->create())->post('/orders/'.$order->id.'/momo/status')->assertNotFound();
    }

    public function test_mismatched_payment_cannot_mark_order_paid(): void
    {
        $order = $this->order();
        $order->update(['momo_reference' => (string) Str::uuid(), 'momo_phone' => '250781234567']);
        Http::fake([
            '*/collection/token/' => Http::response(['access_token' => 'token']),
            '*/requesttopay/*' => Http::response(['status' => 'SUCCESSFUL', 'externalId' => $order->order_number,
                'amount' => '1', 'currency' => 'RWF', 'payer' => ['partyId' => '250781234567']]),
        ]);
        $this->post('/orders/'.$order->id.'/momo/status')->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_unconfigured_momo_is_disabled(): void
    {
        $order = $this->order();
        config(['momo.enabled' => false]);
        Http::preventStrayRequests();
        $this->post('/orders/'.$order->id.'/momo', ['phone' => '0781234567'])->assertStatus(503);
        $this->assertArrayNotHasKey('mtn_momo', \App\Http\Controllers\ShopController::paymentMethods());
        Http::assertNothingSent();
    }
}
