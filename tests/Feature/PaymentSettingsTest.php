<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function settings(array $values = []): array
    {
        return array_merge(['cash_enabled' => '1', 'pawapay_enabled' => '0', 'momo_enabled' => '0',
            'pawapay_mode' => 'sandbox', 'momo_mode' => 'sandbox', 'momo_host' => 'https://proxy.momoapi.mtn.com'], $values);
    }

    public function test_super_admin_can_save_encrypted_settings_without_exposing_credentials(): void
    {
        Http::preventStrayRequests();
        $super = User::factory()->create(['role' => 'super_admin']);
        $this->asVerifiedAdmin($super)->put('/admin/payment-settings', $this->settings([
            'pawapay_enabled' => '1', 'pawapay_token' => 'secret-test-token',
        ]))->assertRedirect(route('admin.payments.edit'))->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('secret-test-token', DB::table('payment_settings')->value('configuration'));
        $this->assertSame('secret-test-token', PaymentSetting::findOrFail(1)->configuration['pawapay.api_token']);
        $this->assertSame($super->id, PaymentSetting::findOrFail(1)->updated_by);
        $this->get('/admin/payment-settings')->assertOk()->assertDontSee('secret-test-token')
            ->assertViewHas('pawapayReady', true)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString('secret-test-token', ActivityLog::latest()->firstOrFail()->toJson());
        $this->put('/admin/payment-settings', $this->settings(['pawapay_enabled' => '1', 'pawapay_token' => '']))
            ->assertSessionHasNoErrors();
        $this->assertSame('secret-test-token', PaymentSetting::findOrFail(1)->configuration['pawapay.api_token']);
        Http::assertNothingSent();
    }

    public function test_settings_apply_to_checkout_and_restore_request_configuration(): void
    {
        $record = PaymentSetting::findOrFail(1);
        $record->configuration = ['shop.payment_methods' => [], 'pawapay.enabled' => true,
            'pawapay.base_url' => 'https://api.sandbox.pawapay.io', 'pawapay.api_token' => 'runtime-secret'];
        $record->save();
        $original = config('pawapay.api_token');
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']))
            ->get('/admin/payment-settings')->assertViewHas('cashEnabled', false)->assertViewHas('pawapayReady', true);
        $this->assertSame($original, config('pawapay.api_token'));
    }

    public function test_customer_checkout_uses_saved_payment_options(): void
    {
        $record = PaymentSetting::findOrFail(1);
        $record->configuration = ['shop.payment_methods' => [], 'pawapay.enabled' => true,
            'pawapay.base_url' => 'https://api.sandbox.pawapay.io', 'pawapay.api_token' => 'runtime-secret', 'momo.enabled' => false];
        $record->save();
        $product = \App\Models\Product::create(['name' => 'Checkout item', 'slug' => 'checkout-item', 'sku' => 'PAYMENT-TEST',
            'description' => 'Payment options fixture', 'stock' => 3, 'price' => 1000, 'is_active' => true,
            'images' => ['products/one.jpg', 'products/two.jpg']]);
        $this->actingAs(User::factory()->create(['role' => 'customer']));
        $this->post('/cart/'.$product->id, ['quantity' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/checkout')->assertOk()->assertSee('MTN Mobile Money via pawaPay')->assertDontSee('Cash on delivery')->assertDontSee('runtime-secret');
        $this->post('/checkout', ['payment_method' => 'cash_on_delivery', 'shipping_address' => 'Kigali', 'checkout_token' => session('checkout_token')])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_regular_admin_customer_and_unverified_super_cannot_modify_settings(): void
    {
        foreach (['admin', 'customer'] as $role) {
            $this->asVerifiedAdmin(User::factory()->create(['role' => $role]));
            $this->get('/admin/payment-settings')->assertForbidden();
            $this->put('/admin/payment-settings', $this->settings())->assertForbidden();
        }
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->put('/admin/payment-settings', $this->settings())->assertRedirect(route('login'));
        $this->assertNull(PaymentSetting::findOrFail(1)->configuration);
    }

    public function test_invalid_configuration_is_rejected_without_flashing_secrets(): void
    {
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->put('/admin/payment-settings', $this->settings(['pawapay_enabled' => '1']))
            ->assertSessionHasErrors('pawapay_token');
        $this->put('/admin/payment-settings', $this->settings(['cash_enabled' => '0']))
            ->assertSessionHasErrors('cash_enabled');
        $this->put('/admin/payment-settings', $this->settings(['momo_host' => 'https://attacker.test', 'pawapay_token' => 'never-flash-this']))
            ->assertSessionHasErrors('momo_host')->assertSessionMissing('_old_input.pawapay_token');
        $this->assertNull(PaymentSetting::findOrFail(1)->configuration);
    }

    public function test_production_rejects_enabled_sandbox_and_momo_requires_credentials(): void
    {
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->put('/admin/payment-settings', $this->settings(['momo_enabled' => '1', 'momo_mode' => 'live']))
            ->assertSessionHasErrors(['momo_user', 'momo_key', 'momo_subscription']);
        $this->app->instance('env', 'production');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->put('/admin/payment-settings', $this->settings(['pawapay_enabled' => '1', 'pawapay_token' => 'sandbox-secret']))
            ->assertSessionHasErrors('pawapay_mode');
        $this->assertNull(PaymentSetting::findOrFail(1)->configuration);
    }

    public function test_momo_live_configuration_uses_rwanda_and_preserves_cash_option(): void
    {
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']))
            ->put('/admin/payment-settings', $this->settings(['momo_enabled' => '1', 'momo_mode' => 'live',
                'momo_host' => 'https://momoapi.momo.africa', 'momo_user' => 'user-id', 'momo_key' => 'credential', 'momo_subscription' => 'subscription']))
            ->assertSessionHasNoErrors();
        $settings = PaymentSetting::findOrFail(1)->configuration;
        $this->assertSame('RWF', $settings['momo.currency']);
        $this->assertSame('mtnrwanda', $settings['momo.environment']);
        $this->get('/admin/payment-settings')->assertViewHas('momoReady', true)->assertViewHas('cashEnabled', true);
    }
}
