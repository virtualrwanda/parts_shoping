<?php
namespace App\Observers;

use App\Jobs\SendProductNewsletter;
use App\Models\{Product, NewsletterSubscriber};
use App\Services\ConfiguredEmail;
use Illuminate\Support\Facades\DB;

class ProductNewsletterObserver
{
    public function saved(Product $product): void
    {
        $settings = ConfiguredEmail::settings();
        if (!\Illuminate\Support\Facades\Schema::hasTable('newsletter_deliveries') || !$product->is_store_ready || $product->newsletter_announced_at) return;
        DB::transaction(function () use ($product, $settings) {
            $claimed = DB::table('products')->where('id', $product->id)->whereNull('newsletter_announced_at')->update(['newsletter_announced_at' => now()]);
            if (!$claimed || !($settings['enabled'] ?? false) || !($settings['newsletter_enabled'] ?? false)) return;
            NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->chunkById(100, function ($subscribers) use ($product) {
                foreach ($subscribers as $subscriber) {
                    $id = DB::table('newsletter_deliveries')->insertGetId(['product_id' => $product->id, 'subscriber_id' => $subscriber->id, 'created_at' => now(), 'updated_at' => now()]);
                    SendProductNewsletter::dispatch($id)->onConnection('database')->beforeCommit();
                }
            });
        });
    }
}
