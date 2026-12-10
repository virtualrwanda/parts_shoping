<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('machine_listings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('machine', 40);
            $table->string('image');
            $table->unsignedInteger('hourly_rate');
            $table->unsignedInteger('daily_rate');
            $table->timestamps();
        });
        Schema::table('equipment_bookings', function (Blueprint $table) {
            $table->foreignId('listing_id')->nullable()->constrained('machine_listings');
            $table->unsignedInteger('unit_price')->nullable();
            $table->unsignedBigInteger('booking_total')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('equipment_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('listing_id');
            $table->dropColumn(['unit_price', 'booking_total']);
        });
        Schema::dropIfExists('machine_listings');
    }
};
