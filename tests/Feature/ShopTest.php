<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create(['name' => 'Brake pads', 'slug' => 'brake-pads', 'sku' => 'BP',
            'description' => 'Reliable brake pads', 'images' => ['products/one.jpg', 'products/two.jpg'], 'price' => 25000, 'stock' => 5]);
    }

    public function test_registration_hashes_password_and_ignores_admin_role(): void
    {
        $password = 'Strong!Password123';
        $this->post('/signup', ['name' => 'Customer', 'email' => 'CUSTOMER@example.com',
            'password' => $password, 'password_confirmation' => $password, 'role' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect(route('shop.home'));
        $user = User::firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect(route('shop.home'));
        $this->assertGuest();
    }

    public function test_login_and_access_controls(): void
    {
        $user = User::factory()->create(['password' => 'Strong!Password123']);
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
        $this->get('/signup')->assertOk();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'Strong!Password123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/products')->assertForbidden();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_checkout_uses_server_prices_and_is_idempotent_and_private(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $this->get('/')->assertOk()->assertSee('RWF 25,000');
        $this->post('/cart/'.$product->id, ['quantity' => 2])->assertSessionHasNoErrors();
        $this->get('/cart')->assertOk()->assertSee('RWF 50,000');
        $this->actingAs($customer)->get('/checkout')->assertOk();
        $payload = ['shipping_address' => 'Kigali, Kacyiru, 0780000000', 'payment_method' => 'cash_on_delivery',
            'checkout_token' => session('checkout_token'), 'total' => 1, 'payment_status' => 'paid', 'user_id' => 999];
        $this->post('/checkout', $payload)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertEquals(50000, $order->total);
        $this->assertSame('RWF', $order->currency);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertEquals($customer->id, $order->user_id);
        $this->assertEquals(3, $product->fresh()->stock);
        $this->assertFalse(session()->has('cart'));
        $this->post('/checkout', $payload)->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, Order::count());
        $this->get('/orders')->assertOk()->assertSee($order->order_number);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Order received');
        $this->actingAs(User::factory()->create())->get('/orders/'.$order->id)->assertNotFound();
    }

    public function test_stock_and_payment_validation_do_not_create_orders(): void
    {
        $product = $this->product();
        $this->post('/cart/'.$product->id, ['quantity' => 6])->assertSessionHasErrors('quantity');
        $this->post('/cart/'.$product->id, ['quantity' => 2]);
        $this->actingAs(User::factory()->create())->get('/checkout');
        $payload = ['shipping_address' => 'Kigali', 'payment_method' => 'credit_card', 'checkout_token' => session('checkout_token')];
        $this->post('/checkout', $payload)->assertSessionHasErrors('payment_method');
        $product->update(['stock' => 1]);
        $payload['payment_method'] = 'cash_on_delivery';
        $this->post('/checkout', $payload)->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->assertEquals(1, $product->fresh()->stock);
        $this->patch('/cart/'.$product->id, ['quantity' => 0])->assertRedirect(route('cart'));
        $this->get('/cart')->assertSee('Your cart is empty');
    }
}
