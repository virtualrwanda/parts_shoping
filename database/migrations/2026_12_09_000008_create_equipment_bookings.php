<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('equipment_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('machine', 40);
            $table->string('location');
            $table->string('activity');
            $table->date('start_date');
            $table->unsignedInteger('duration');
            $table->string('duration_unit', 10);
            $table->decimal('land_size', 12, 3);
            $table->string('land_unit', 10);
            $table->string('status', 20)->default('requested');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_bookings');
    }
};
