<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id(); $table->string('eyebrow', 100)->nullable(); $table->string('headline', 160);
            $table->string('accent', 100)->nullable(); $table->text('description')->nullable();
            $table->string('caption', 160)->nullable(); $table->string('template', 30)->default('illustration');
            $table->string('image')->nullable(); $table->string('image_alt')->nullable();
            $table->string('primary_label', 60); $table->string('primary_target', 30)->default('shop');
            $table->string('secondary_label', 60)->nullable(); $table->string('secondary_target', 30)->nullable();
            $table->unsignedInteger('sort_order')->default(0); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('hero_settings', function (Blueprint $table) {
            $table->id(); $table->boolean('autoplay')->default(true); $table->unsignedInteger('interval_seconds')->default(7); $table->timestamps();
        });
        DB::table('hero_settings')->insert(['id' => 1, 'autoplay' => true, 'interval_seconds' => 7, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hero_slides')->insert(['eyebrow' => "BUILT FOR WHAT'S NEXT", 'headline' => 'Keep moving.', 'accent' => 'Keep building.',
            'description' => 'Your next upgrade starts here. Explore vehicle parts and construction essentials. All in one place, right here in Rwanda.',
            'caption' => 'PARTS. PROJECTS. POSSIBILITIES.', 'template' => 'illustration', 'primary_label' => 'Discover the collection', 'primary_target' => 'shop',
            'secondary_label' => 'Rent equipment', 'secondary_target' => 'rentals', 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }
    public function down(): void { Schema::dropIfExists('hero_settings'); Schema::dropIfExists('hero_slides'); }
};
