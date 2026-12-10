<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('momo_reference')->nullable()->unique();
            $table->string('momo_phone', 12)->nullable();
            $table->string('momo_status')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['momo_reference', 'momo_phone', 'momo_status']));
    }
};
