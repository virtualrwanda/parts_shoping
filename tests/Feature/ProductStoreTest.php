<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductStoreTest extends TestCase
{
    use RefreshDatabase;

    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_products_require_two_images_and_description_and_can_be_edited(): void
    {
        Storage::fake('public');
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $payload = ['name' => 'Brake set', 'description' => 'Reliable ceramic brake set.', 'price' => 20000,
            'sku' => 'BRAKE', 'stock' => 4, 'category_type' => 'vehicle-parts', 'is_active' => 1];
        $this->post('/admin/products', $payload + ['images' => [$this->photo('one.png')]])->assertSessionHasErrors('images');
        $invalid = $payload;
        $invalid['description'] = '';
        $this->post('/admin/products', $invalid + ['images' => [$this->photo('one.png'), $this->photo('two.png')]])->assertSessionHasErrors('description');
        $this->post('/admin/products', $payload + ['images' => [$this->photo('one.png'), $this->photo('two.png')]])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertCount(2, $product->images);
        foreach ($product->images as $path) { Storage::disk('public')->assertExists($path); }
        $this->get('/')->assertSee('Brake set')->assertDontSee('Reliable ceramic brake set.')->assertSee('In stock');
        $this->get('/')->assertSee($product->image_urls[0])->assertDontSee($product->image_urls[1]);
        $this->get(route('shop.product', $product))->assertOk()->assertSee($product->image_urls[1])->assertSee('Reliable ceramic brake set.');
        $this->get('/admin/products/'.$product->id.'/edit')->assertSee('name="description"', false)->assertSee('name="images[]"', false);
        $this->put('/admin/products/'.$product->id, $payload + ['remove_images' => [$product->images[0]]])->assertSessionHasErrors('images');
        $payload['is_active'] = 0;
        $this->put('/admin/products/'.$product->id, $payload)->assertSessionHasNoErrors();
        $this->assertFalse($product->fresh()->is_active);
        $this->get('/')->assertDontSee('Brake set');
    }

    public function test_incomplete_products_are_hidden_and_out_of_stock_status_is_visible(): void
    {
        $product = Product::create(['name' => 'Incomplete item', 'slug' => 'incomplete', 'description' => 'A description',
            'price' => 10, 'sku' => 'TEST', 'stock' => 0, 'images' => ['products/one.png']]);
        $this->get('/')->assertDontSee('Incomplete item');
        $this->post('/cart/'.$product->id, ['quantity' => 1])->assertNotFound();
        $product->update(['images' => ['products/one.png', 'products/two.png']]);
        $this->get('/')->assertSee('Incomplete item')->assertSee('Out of stock');
        $this->post('/cart/'.$product->id, ['quantity' => 1])->assertSessionHasErrors('quantity');
    }
}
