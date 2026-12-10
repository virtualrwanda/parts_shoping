<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $products = [
            [
                'name' => 'V8 Engine Block Assembly',
                'description' => 'High-performance cast iron V8 engine block assembly for heavy duty trucks.',
                'price' => 2499.99,
                'sale_price' => 2299.99,
                'sku' => 'ENG-V8-BLOCK',
                'stock' => 5,
                'type' => 'simple',
                'category_type' => 'vehicle-parts',
                'category_slug' => 'engine-parts',
                'specifications' => ['Material' => 'Cast Iron', 'Displacement' => '5.7L', 'Cylinders' => '8'],
                'images' => ['products/v8_engine_1.jpg', 'products/v8_engine_2.jpg'],
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'High-Performance Brake Pads',
                'description' => 'Ceramic brake pads for front wheels providing superior stopping power and low dust.',
                'price' => 89.99,
                'sale_price' => null,
                'sku' => 'BRK-CER-FNT',
                'stock' => 50,
                'type' => 'simple',
                'category_type' => 'vehicle-parts',
                'category_slug' => 'brakes-suspension',
                'specifications' => ['Material' => 'Ceramic', 'Placement' => 'Front', 'Warranty' => '2 Years'],
                'images' => ['products/brake_pads_1.jpg', 'products/brake_pads_2.jpg'],
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => 'LED Headlight Conversion Kit',
                'description' => 'Super bright H11 LED headlight bulbs kit, 12000LM, 6500K cool white.',
                'price' => 59.99,
                'sale_price' => 49.99,
                'sku' => 'LGT-LED-H11',
                'stock' => 120,
                'type' => 'simple',
                'category_type' => 'vehicle-parts',
                'category_slug' => 'electrical-lighting',
                'specifications' => ['Brightness' => '12000 LM', 'Color Temp' => '6500K', 'Lifespan' => '50000 Hrs'],
                'images' => ['products/led_headlights_1.jpg', 'products/led_headlights_2.jpg'],
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'All-Terrain SUV Tire',
                'description' => 'Heavy-duty 265/70R17 all-terrain tire for off-road SUVs and light trucks.',
                'price' => 189.99,
                'sale_price' => null,
                'sku' => 'TIR-AT-265',
                'stock' => 24,
                'type' => 'simple',
                'category_type' => 'vehicle-parts',
                'category_slug' => 'tires-wheels',
                'specifications' => ['Size' => '265/70R17', 'Load Index' => '115', 'Speed Rating' => 'T'],
                'images' => ['products/tire_at_1.jpg', 'products/tire_at_2.jpg'],
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Portland Cement Bag (40kg)',
                'description' => 'High-strength Type I/II Portland cement, perfect for general concrete work.',
                'price' => 12.50,
                'sale_price' => null,
                'sku' => 'CON-CEM-40K',
                'stock' => 500,
                'type' => 'simple',
                'category_type' => 'construction',
                'category_slug' => 'cement-concrete',
                'specifications' => ['Weight' => '40 kg', 'Type' => 'Portland Type I/II'],
                'images' => ['products/cement_bag_1.jpg', 'products/cement_bag_2.jpg'],
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Premium Douglas Fir Lumber 2x4x8',
                'description' => 'High-quality stud grade Douglas fir lumber, kiln-dried for stability.',
                'price' => 4.99,
                'sale_price' => 3.99,
                'sku' => 'LMB-DF-248',
                'stock' => 1000,
                'type' => 'simple',
                'category_type' => 'construction',
                'category_slug' => 'lumber-wood',
                'specifications' => ['Size' => '2 in. x 4 in. x 8 ft.', 'Wood Type' => 'Douglas Fir', 'Condition' => 'Kiln-Dried'],
                'images' => ['products/lumber_fir_1.jpg', 'products/lumber_fir_2.jpg'],
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Structural Steel Rebar #4 (1/2")',
                'description' => 'Grade 60 carbon steel reinforcing rebar, 20ft length.',
                'price' => 14.50,
                'sale_price' => null,
                'sku' => 'STL-REB-04',
                'stock' => 300,
                'type' => 'simple',
                'category_type' => 'construction',
                'category_slug' => 'steel-metals',
                'specifications' => ['Size' => '1/2 inch', 'Length' => '20 ft', 'Grade' => '60 Carbon Steel'],
                'images' => ['products/rebar_1.jpg', 'products/rebar_2.jpg'],
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => '20V Max Cordless Drill Combo Kit',
                'description' => 'Includes drill/driver, impact driver, two 2.0Ah batteries, charger, and bag.',
                'price' => 159.99,
                'sale_price' => 129.99,
                'sku' => 'TOL-CRL-20V',
                'stock' => 40,
                'type' => 'simple',
                'category_type' => 'construction',
                'category_slug' => 'tools-equipment',
                'specifications' => ['Voltage' => '20V MAX', 'Batteries' => 'Two 2.0Ah Li-Ion', 'Speed' => '0-1500 RPM'],
                'images' => ['products/drill_kit_1.jpg', 'products/drill_kit_2.jpg'],
                'is_featured' => true,
                'is_active' => true,
            ],
        ];

        foreach ($products as $p) {
            $cat = Category::where('slug', $p['category_slug'])->first();
            unset($p['category_slug']);
            if ($cat) {
                $p['category_id'] = $cat->id;
            }
            $p['slug'] = Str::slug($p['name']);
            Product::create($p);
        }
    }
}
