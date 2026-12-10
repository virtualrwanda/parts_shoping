<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_admin_pages_render(): void
    {
        $this->seed();
        $product = Product::firstOrFail();
        $this->asVerifiedAdmin(User::firstOrFail());
        $product->update(['images' => ['products/one.jpg', 'products/two.jpg']]);
        foreach (['/admin', '/admin/products', '/admin/products/create', '/admin/products/'.$product->id.'/edit',
            '/admin/categories', '/admin/categories/create', '/admin/categories/1/edit', '/admin/orders',
            '/admin/orders/create', '/admin/orders/'.Order::firstOrFail()->id,
            '/admin/activity-logs', '/admin/activity-logs/product/'.$product->id] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/products/'.$product->id)->assertRedirect(route('admin.products.edit', $product));
        $this->post('/admin/activity-logs/clear-old')->assertRedirect();
    }

    public function test_order_stock_tracks_cancellation_and_reopening(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $product = Product::create(['name' => 'Test part', 'slug' => 'test-part', 'description' => 'Part',
            'sku' => 'TEST', 'price' => 10, 'stock' => 5]);
        $payload = ['user_id' => $user->id, 'shipping_address' => 'Kigali', 'payment_method' => 'cash',
            'status' => 'pending', 'payment_status' => 'unpaid',
            'items' => [['product_id' => $product->id, 'quantity' => 2]]];
        $this->post('/admin/orders', $payload)->assertSessionHasNoErrors()->assertRedirect(route('admin.orders.index'));
        $order = Order::firstOrFail();
        $this->assertNotEmpty($order->order_number);
        $this->assertEquals(3, $product->fresh()->stock);
        foreach (['cancelled' => 5, 'pending' => 3] as $status => $stock) {
            $this->put('/admin/orders/'.$order->id, ['status' => $status, 'payment_status' => 'unpaid'])->assertSessionHasNoErrors();
            $this->assertEquals($stock, $product->fresh()->stock);
        }
        $payload['status'] = 'cancelled';
        $this->post('/admin/orders', $payload)->assertSessionHasNoErrors();
        $this->assertEquals(3, $product->fresh()->stock);
    }
}
