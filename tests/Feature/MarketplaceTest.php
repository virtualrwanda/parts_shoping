<?php

namespace Tests\Feature;

use App\Models\{Address, Coupon, Order, Product, Quote, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        $suffix = Product::count() + 1;
        return Product::create($attributes + ['name' => 'Part '.$suffix, 'sku' => 'PART-'.$suffix, 'slug' => 'part-'.$suffix,
            'description' => 'Reliable equipment for your projects.', 'price' => 10000, 'stock' => 100,
            'category_type' => 'vehicle-parts', 'images' => ['products/one.jpg', 'products/two.jpg'],
            'specifications' => ['Material' => 'Steel']]);
    }

    private function order(User $user, Product $product, string $status = 'delivered'): Order
    {
        $order = Order::create(['user_id' => $user->id, 'subtotal' => 10000, 'tax' => 0, 'shipping' => 0, 'total' => 10000,
            'status' => $status, 'payment_status' => 'paid', 'shipping_address' => 'Kigali', 'payment_method' => 'cash_on_delivery']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'price' => 10000, 'quantity' => 1, 'total' => 10000]);
        return $order;
    }

    public function test_product_search_sorting_details_and_recently_viewed(): void
    {
        $product = $this->product(['name' => 'Brake kit', 'price' => 15000]);
        $second = $this->product(['name' => 'Drill kit', 'category_type' => 'construction', 'price' => 30000]);
        $this->get('/?min_price=14000&max_price=20000&sort=price_asc')->assertOk()->assertSee('Brake kit')->assertDontSee('Drill kit');
        $this->get('/?q=PART-1')->assertOk()->assertSee('Brake kit')->assertDontSee('Drill kit');
        $this->get('/?category=construction')->assertOk()->assertSee('Drill kit')->assertDontSee('Brake kit');
        $this->get('/products/'.$product->id)->assertOk()->assertSee('Specifications')->assertSee('No ratings yet');
        $this->get('/products/'.$second->id)->assertOk()->assertSee('Recently viewed')->assertSee('Brake kit');
    }

    public function test_wishlist_is_private_and_comparison_is_limited(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->product();
        $this->post('/wishlist/'.$product->id)->assertRedirect(route('login'));
        $this->actingAs($user)->post('/wishlist/'.$product->id)->assertSessionHasNoErrors();
        $this->post('/wishlist/'.$product->id);
        $this->assertDatabaseCount('wishlists', 1);
        $this->get('/wishlist')->assertOk()->assertSee($product->name);
        $this->actingAs($other)->get('/wishlist')->assertOk()->assertDontSee($product->name);
        $this->delete('/wishlist/'.$product->id);
        $this->assertDatabaseCount('wishlists', 1);
        foreach (range(1, 4) as $index) {
            $item = $index === 1 ? $product : $this->product();
            $this->post('/compare/'.$item->id)->assertRedirect(route('compare'));
        }
        $this->post('/compare/'.$this->product()->id)->assertSessionHasErrors('compare');
        $this->get('/compare')->assertOk()->assertSee('Material');
    }

    public function test_reviews_require_delivered_purchase_and_one_review_per_buyer(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $data = ['rating' => 5, 'title' => 'Excellent equipment', 'body' => 'Good quality equipment for my workshop.'];
        $this->actingAs($user)->post('/products/'.$product->id.'/reviews', $data)->assertForbidden();
        $order = $this->order($user, $product, 'processing');
        $this->post('/products/'.$product->id.'/reviews', $data)->assertForbidden();
        $order->update(['status' => 'delivered']);
        $this->post('/products/'.$product->id.'/reviews', $data)->assertSessionHasNoErrors();
        $data['rating'] = 4;
        $this->post('/products/'.$product->id.'/reviews', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reviews', 1);
        $this->get('/products/'.$product->id)->assertOk()->assertSee('Verified purchase')->assertSee('4.0 / 5');
    }

    public function test_addresses_and_checkout_discount_are_owned_and_server_validated(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $address = Address::create(['user_id' => $user->id, 'label' => 'Work', 'recipient' => 'Customer',
            'phone' => '0781234567', 'district' => 'Gasabo', 'sector' => 'Kacyiru', 'street' => 'KG 1']);
        $this->actingAs($other)->delete('/account/addresses/'.$address->id)->assertNotFound();
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Work');
        $coupon = Coupon::create(['code' => 'SAVE2000', 'amount' => 2000, 'minimum_subtotal' => 10000,
            'usage_limit' => 1, 'expires_at' => now()->addDay(), 'is_active' => true]);
        $this->post('/cart/'.$product->id, ['quantity' => 2]);
        $this->post('/cart/coupon/apply', ['code' => 'save2000'])->assertSessionHasNoErrors();
        $this->get('/checkout')->assertOk()->assertSee('RWF 18,000');
        $payload = ['address_id' => $address->id, 'checkout_token' => session('checkout_token'), 'payment_method' => 'cash_on_delivery', 'discount' => 19999];
        $this->post('/checkout', $payload)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertEquals(18000, $order->total);
        $this->assertEquals(2000, $order->discount);
        $this->assertStringContainsString('Kacyiru', $order->shipping_address);
        $this->post('/checkout', $payload)->assertSessionHasNoErrors();
        $this->assertEquals(1, $coupon->fresh()->used);
        $this->assertDatabaseCount('orders', 1);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('SAVE2000');
        $this->actingAs($other)->post('/cart/'.$product->id, ['quantity' => 2]);
        $this->post('/cart/coupon/apply', ['code' => 'SAVE2000'])->assertSessionHasErrors('coupon');
        $this->get('/checkout');
        $this->post('/checkout', ['address_id' => $address->id, 'checkout_token' => session('checkout_token'), 'payment_method' => 'cash_on_delivery'])->assertSessionHasErrors('address_id');
    }

    public function test_reordering_checks_ownership_and_current_stock(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $order = $this->order($user, $product);
        $this->actingAs(User::factory()->create())->post('/orders/'.$order->id.'/reorder')->assertNotFound();
        $this->actingAs($user)->post('/orders/'.$order->id.'/reorder')->assertRedirect(route('cart'));
        $this->assertSame(1, session('cart')[$product->id]);
        $product->update(['stock' => 0]);
        $this->post('/orders/'.$order->id.'/reorder')->assertSessionHasErrors('reorder');
        $this->assertSame(1, session('cart')[$product->id]);
    }

    public function test_wholesale_quote_offer_acceptance_is_private_and_idempotent(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($customer)->get('/quotes/create')->assertOk();
        $this->post('/quotes', ['product_id' => $product->id, 'company' => 'Kigali Workshop', 'quantity' => 10, 'requirements' => 'Need ten units delivered to Gasabo.'])->assertRedirect(route('quotes.index'));
        $quote = Quote::firstOrFail();
        $offer = ['unit_price' => 7500, 'response' => 'Ten units at the agreed wholesale price.', 'expires_at' => now()->addDay()->toDateTimeString()];
        $this->put('/admin/quotes/'.$quote->id, $offer)->assertForbidden();
        $this->asVerifiedAdmin($admin)->get('/admin/quotes')->assertOk();
        $this->put('/admin/quotes/'.$quote->id, $offer)->assertSessionHasNoErrors();
        $this->actingAs($customer)->get('/quotes')->assertOk()->assertSee('RWF 75,000');
        $payload = ['shipping_address' => 'Gasabo, Kigali', 'payment_method' => 'cash_on_delivery', 'unit_price' => 1];
        $this->post('/quotes/'.$quote->id.'/accept', $payload)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertEquals(75000, $order->total);
        $this->assertEquals(90, $product->fresh()->stock);
        $this->post('/quotes/'.$quote->id.'/accept', $payload)->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->actingAs(User::factory()->create())->post('/quotes/'.$quote->id.'/accept', $payload)->assertNotFound();
    }

    public function test_discount_management_is_admin_only(): void
    {
        $data = ['code' => 'WELCOME', 'amount' => 1000, 'minimum_subtotal' => 5000, 'usage_limit' => 20, 'expires_at' => now()->addWeek()->toDateTimeString()];
        $this->actingAs(User::factory()->create())->post('/admin/coupons', $data)->assertForbidden();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))->post('/admin/coupons', $data)->assertSessionHasNoErrors();
        $this->get('/admin/coupons')->assertOk()->assertSee('WELCOME');
        $coupon = Coupon::firstOrFail();
        $this->patch('/admin/coupons/'.$coupon->id)->assertSessionHasNoErrors();
        $this->assertFalse($coupon->fresh()->is_active);
    }

    public function test_support_and_return_requests_are_private_and_do_not_issue_refunds(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $order = $this->order($customer, $product, 'processing');
        $payload = ['type' => 'return', 'subject' => 'Need to return item', 'message' => 'The item is not suitable for our vehicle.', 'order_id' => $order->id];
        $this->actingAs($customer)->post('/support', $payload)->assertSessionHasErrors('order_id');
        $order->update(['status' => 'delivered']);
        $this->post('/support', $payload)->assertSessionHasNoErrors();
        $ticket = \App\Models\SupportRequest::firstOrFail();
        $this->get('/support')->assertOk()->assertSee('Need to return item');
        $this->actingAs(User::factory()->create())->get('/support')->assertOk()->assertDontSee('Need to return item');
        $this->post('/support', $payload)->assertSessionHasErrors('order_id');
        $response = ['status' => 'reviewing', 'response' => 'We are reviewing your return request.'];
        $this->put('/admin/support/'.$ticket->id, $response)->assertForbidden();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))->get('/admin/support')->assertOk();
        $this->put('/admin/support/'.$ticket->id, $response)->assertSessionHasNoErrors();
        $this->actingAs($customer)->get('/support')->assertSee('We are reviewing your return request.');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('delivered', $order->fresh()->status);
    }

    public function test_expired_wholesale_offers_and_discount_codes_cannot_be_used(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $this->actingAs($customer);
        $quote = Quote::create(['user_id' => $customer->id, 'product_id' => $product->id, 'company' => 'Workshop', 'quantity' => 10,
            'requirements' => 'Ten units for our workshop.', 'status' => 'quoted', 'unit_price' => 5000, 'expires_at' => now()->subMinute()]);
        $this->post('/quotes/'.$quote->id.'/accept', ['shipping_address' => 'Kigali', 'payment_method' => 'cash_on_delivery'])->assertSessionHasErrors('quote');
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(100, $product->fresh()->stock);
        Coupon::create(['code' => 'EXPIRED', 'amount' => 1000, 'minimum_subtotal' => 0, 'usage_limit' => 1, 'expires_at' => now()->subMinute()]);
        $this->post('/cart/'.$product->id, ['quantity' => 1]);
        $this->post('/cart/coupon/apply', ['code' => 'EXPIRED'])->assertSessionHasErrors('coupon');
        $this->assertFalse(session()->has('coupon'));
    }
}
