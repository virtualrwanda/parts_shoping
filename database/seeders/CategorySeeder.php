<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            // Vehicle Parts
            ['name' => 'Engine Parts', 'slug' => 'engine-parts', 'type' => 'product', 'icon' => 'fa-engine'],
            ['name' => 'Brakes & Suspension', 'slug' => 'brakes-suspension', 'type' => 'product', 'icon' => 'fa-brake'],
            ['name' => 'Electrical & Lighting', 'slug' => 'electrical-lighting', 'type' => 'product', 'icon' => 'fa-lightbulb'],
            ['name' => 'Tires & Wheels', 'slug' => 'tires-wheels', 'type' => 'product', 'icon' => 'fa-tire'],
            
            // Construction Materials
            ['name' => 'Cement & Concrete', 'slug' => 'cement-concrete', 'type' => 'product', 'icon' => 'fa-cube'],
            ['name' => 'Lumber & Wood', 'slug' => 'lumber-wood', 'type' => 'product', 'icon' => 'fa-tree'],
            ['name' => 'Steel & Metals', 'slug' => 'steel-metals', 'type' => 'product', 'icon' => 'fa-industry'],
            ['name' => 'Tools & Equipment', 'slug' => 'tools-equipment', 'type' => 'product', 'icon' => 'fa-tools'],
            
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}