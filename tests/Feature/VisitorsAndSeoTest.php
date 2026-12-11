<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorsAndSeoTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $extra = []): Product
    {
        return Product::create(array_merge(['name' => 'Brake pads', 'slug' => 'brake-pads', 'sku' => 'SEO-TEST',
            'description' => 'Reliable brake pads for vehicles in Rwanda.', 'price' => 25000, 'stock' => 4,
            'is_active' => true, 'images' => ['products/one.jpg', 'products/two.jpg']], $extra));
    }

    public function test_repeat_views_count_one_daily_session_and_timezone_rollover_adds_a_day(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-11 21:59:00', 'UTC'));
        $this->withHeader('User-Agent', 'Mozilla/5.0 Safari/537.36');
        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->assertDatabaseCount('daily_visitors', 1);
        $this->assertDatabaseHas('daily_visitors', ['day' => '2026-12-11', 'page_views' => 2]);
        $this->assertSame(64, strlen(DB::table('daily_visitors')->value('visitor_hash')));
        $this->travel(2)->minutes();
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('daily_visitors', ['day' => '2026-12-12', 'page_views' => 1]);
        $this->travelBack();
    }

    public function test_bots_admins_private_pages_and_missing_products_are_not_counted(): void
    {
        $this->withHeader('User-Agent', 'Googlebot')->get('/')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/login')->assertOk();
        $this->get('/products/999999')->assertNotFound();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))->get('/')->assertOk();
        $this->assertDatabaseCount('daily_visitors', 0);
    }

    public function test_visitor_reports_include_zero_days_and_are_admin_only(): void
    {
        DB::table('daily_visitors')->insert(['day' => now(config('analytics.timezone'))->toDateString(), 'visitor_hash' => str_repeat('a', 64), 'page_views' => 4]);
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/admin/visitors')->assertForbidden();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))->get('/admin/visitors?days=7')
            ->assertOk()->assertViewHas('daily', fn ($days) => $days->count() === 7 && $days->sum('visitors') === 1 && $days->sum('views') === 4);
        $csv = $this->get('/admin/visitors?days=7&export=csv')->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString('Unique daily sessions', $csv);
        $this->assertStringNotContainsString(str_repeat('a', 64), $csv);
    }

    public function test_product_metadata_and_structured_data_use_configured_canonical_domain(): void
    {
        config(['app.url' => 'https://shop.example']);
        $product = $this->product();
        $response = $this->get('/products/'.$product->id);
        $response->assertOk()->assertSee('https://shop.example/products/'.$product->id)
            ->assertSee('Reliable brake pads for vehicles in Rwanda.')
            ->assertSee('application/ld+json')->assertSee('"priceCurrency":"RWF"', false)
            ->assertSee('"@type":"Product"', false);
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, follow')->assertSee('noindex, follow');
        $this->get('/?q=brakes')->assertHeader('X-Robots-Tag', 'noindex, follow');
    }

    public function test_sitemaps_only_list_ready_public_products_and_robots_exposes_sitemap(): void
    {
        config(['app.url' => 'https://shop.example']);
        $ready = $this->product();
        $hidden = $this->product(['sku' => 'HIDDEN', 'slug' => 'hidden', 'is_active' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://shop.example/sitemap-products-1.xml', false);
        $xml = $this->get('/sitemap-products-1.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('/products/'.$ready->id.'</loc>', $xml);
        $this->assertStringNotContainsString('/products/'.$hidden->id.'</loc>', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://shop.example/sitemap.xml', false);
        $this->get('/sitemap-products-999.xml')->assertNotFound();
    }
}
