<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('pawapay_deposit_id')->nullable()->unique();
            $table->string('pawapay_phone', 12)->nullable();
            $table->string('pawapay_provider')->nullable();
            $table->string('pawapay_status')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['pawapay_deposit_id', 'pawapay_phone', 'pawapay_provider', 'pawapay_status']));
    }
};
