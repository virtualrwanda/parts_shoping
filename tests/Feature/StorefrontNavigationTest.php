<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_has_accessible_search_categories_and_mobile_navigation(): void
    {
        $this->get('/')->assertOk()->assertSee('store-query')->assertSee('Search products by name or SKU')
            ->assertSee('Mobile shopping navigation')->assertSee('Vehicle parts')->assertSee('Construction')
            ->assertSee('Create account')->assertSee('storefront.css');
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/')
            ->assertOk()->assertSee('Admin dashboard')->assertSee('Log out')->assertDontSee('Create account');
    }

    public function test_search_trims_terms_respects_category_and_skips_marketing_hero(): void
    {
        foreach (['vehicle-parts', 'construction'] as $index => $category) {
            Product::create(['name' => 'Brake '.($index ? 'tool' : 'pads'), 'slug' => 'item-'.$index, 'sku' => 'NAV-'.$index,
                'description' => 'Reliable product', 'price' => 1000, 'stock' => 3, 'is_active' => true,
                'category_type' => $category, 'images' => ['one.jpg', 'two.jpg']]);
        }
        $this->get('/?q=%20Brake%20&category=vehicle-parts')->assertOk()->assertViewHas('search', 'Brake')
            ->assertViewHas('products', fn ($products) => $products->total() === 1)
            ->assertSee('Brake pads')->assertDontSee('Brake tool')->assertSee('SEARCH RESULTS')->assertDontSee('class="hero"', false);
    }
}
