<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportingTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $stock = 2, bool $active = true): Product
    {
        return Product::create(['name' => $name, 'slug' => fake()->unique()->slug(), 'sku' => fake()->unique()->uuid(),
            'description' => 'Reporting fixture', 'price' => 1000, 'stock' => $stock, 'is_active' => $active]);
    }

    public function test_filters_search_the_full_dataset_and_compute_matching_totals(): void
    {
        for ($i = 0; $i < 30; $i++) $this->product('Matching item '.$i);
        $this->product('Matching hidden item', 50, false);
        $this->product('Other item', 100);
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']))
            ->get('/admin/products?q=Matching&filter=1&per_page=10&sort=name&direction=asc')
            ->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 30 && $products->count() === 10)
            ->assertViewHas('report', fn ($report) => $report['total'] === 32 && $report['matched'] === 30 && (int) $report['metrics']['Stock units'] === 60);
    }

    public function test_csv_exports_all_matches_beyond_current_page_and_neutralizes_formulas(): void
    {
        for ($i = 0; $i < 30; $i++) $this->product('Matching item '.$i);
        $this->product('=Matching formula');
        $this->product('Excluded');
        $response = $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))
            ->get('/admin/products?q=Matching&per_page=10&export=csv');
        $response->assertOk()->assertDownload();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=Matching formula", $csv);
        $this->assertStringNotContainsString('Excluded', $csv);
        $this->assertCount(32, array_filter(explode("\n", trim($csv))));
    }

    public function test_reporting_respects_dates_and_rejects_unsafe_sorting(): void
    {
        $this->product('Old item')->forceFill(['created_at' => now()->subDays(10)])->save();
        $this->product('Current item');
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))
            ->get('/admin/products?from='.now()->subDay()->format('Y-m-d'))
            ->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->get('/admin/products?to='.now()->subDay()->format('Y-m-d'))
            ->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->get('/admin/products?sort=password')->assertSessionHasErrors('sort');
        $this->get('/admin/products?from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
    }

    public function test_customers_cannot_download_administrator_reports(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get('/admin/products?export=csv')->assertForbidden();
    }
}
