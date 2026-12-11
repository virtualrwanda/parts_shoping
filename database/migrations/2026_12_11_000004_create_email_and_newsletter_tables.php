<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_settings', function (Blueprint $table) {
            $table->id(); $table->text('configuration')->nullable(); $table->timestamps();
        });
        DB::table('email_settings')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id(); $table->string('email')->unique(); $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable(); $table->string('token', 64)->unique(); $table->timestamps();
        });
        Schema::create('newsletter_deliveries', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->timestamp('sent_at')->nullable(); $table->timestamps();
            $table->unique(['product_id', 'subscriber_id']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->timestamp('newsletter_announced_at')->nullable());
        DB::table('products')->update(['newsletter_announced_at' => now()]);
    }
    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('newsletter_announced_at'));
        Schema::dropIfExists('newsletter_deliveries'); Schema::dropIfExists('newsletter_subscribers'); Schema::dropIfExists('email_settings');
    }
};
