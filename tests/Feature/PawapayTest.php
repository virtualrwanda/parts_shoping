<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PawapayTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        config(['pawapay.enabled' => true, 'pawapay.api_token' => 'test-token', 'pawapay.base_url' => 'https://api.sandbox.pawapay.io']);
        $user = User::factory()->create();
        $this->actingAs($user);
        return Order::create(['user_id' => $user->id, 'subtotal' => 25000, 'tax' => 0, 'shipping' => 0,
            'total' => 25000, 'status' => 'pending', 'payment_status' => 'unpaid',
            'payment_method' => 'pawapay', 'shipping_address' => 'Kigali']);
    }

    public function test_payment_request_and_verified_completion(): void
    {
        $order = $this->order();
        Http::preventStrayRequests();
        Http::fake(function ($request) use ($order) {
            if ($request->method() === 'POST') {
                return Http::response(['depositId' => $request['depositId'], 'status' => 'ACCEPTED'], 200);
            }
            return Http::response(['status' => 'FOUND', 'data' => [
                'depositId' => $order->fresh()->pawapay_deposit_id, 'status' => 'COMPLETED', 'amount' => '25000', 'currency' => 'RWF',
                'payer' => ['type' => 'MMO', 'accountDetails' => ['phoneNumber' => '250781234567', 'provider' => 'MTN_MOMO_RWA']],
            ]]);
        });
        $this->assertArrayHasKey('pawapay', \App\Http\Controllers\ShopController::paymentMethods());
        $this->assertArrayNotHasKey('mtn_momo', \App\Http\Controllers\ShopController::paymentMethods());
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Pay with pawaPay');
        $this->post('/orders/'.$order->id.'/pawapay', ['phone' => '0781234567'])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->post('/orders/'.$order->id.'/pawapay', ['phone' => '0781234567'])->assertSessionHasNoErrors();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sandbox.pawapay.io/v2/deposits'
            && $request->hasHeader('Authorization', 'Bearer test-token') && $request['amount'] === '25000'
            && $request['currency'] === 'RWF' && $request['payer']['accountDetails']['provider'] === 'MTN_MOMO_RWA');
        $this->post('/orders/'.$order->id.'/pawapay/status')->assertSessionHasNoErrors();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('COMPLETED', $order->fresh()->pawapay_status);
        $this->actingAs(User::factory()->create())->post('/orders/'.$order->id.'/pawapay/status')->assertNotFound();
    }

    public function test_mismatched_payment_remains_unpaid_and_blocks_manual_override(): void
    {
        $order = $this->order();
        $order->update(['pawapay_deposit_id' => (string) Str::uuid(), 'pawapay_phone' => '250781234567',
            'pawapay_provider' => 'MTN_MOMO_RWA', 'pawapay_status' => 'PENDING']);
        Http::fake(['*' => Http::response(['status' => 'FOUND', 'data' => [
            'depositId' => $order->pawapay_deposit_id, 'status' => 'COMPLETED', 'amount' => '1', 'currency' => 'RWF',
            'payer' => ['accountDetails' => ['phoneNumber' => $order->pawapay_phone, 'provider' => 'MTN_MOMO_RWA']],
        ]])]);
        $this->post('/orders/'.$order->id.'/pawapay/status')->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $this->put('/admin/orders/'.$order->id, ['status' => 'cancelled', 'payment_status' => 'paid'])->assertSessionHasErrors('payment_status');
        $this->delete('/admin/orders/'.$order->id)->assertSessionHas('error');
        $this->assertNotNull($order->fresh());
    }

    public function test_unconfigured_gateway_and_not_found_payment(): void
    {
        $order = $this->order();
        config(['pawapay.enabled' => false]);
        Http::preventStrayRequests();
        $this->post('/orders/'.$order->id.'/pawapay', ['phone' => '0781234567'])->assertStatus(503);
        Http::assertNothingSent();
        config(['pawapay.enabled' => true]);
        $order->update(['pawapay_deposit_id' => (string) Str::uuid(), 'pawapay_status' => 'PENDING']);
        Http::fake(['*' => Http::response(['status' => 'NOT_FOUND'])]);
        $this->post('/orders/'.$order->id.'/pawapay/status')->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }
}
