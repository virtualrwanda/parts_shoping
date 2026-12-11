<?php
namespace App\Jobs;

use App\Mail\NewProductNewsletter;
use App\Models\{Product, NewsletterSubscriber};
use App\Services\ConfiguredEmail;
use App\Support\Seo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{DB, Mail, URL};

class SendProductNewsletter implements ShouldQueue
{
    use Queueable;
    public int $tries = 3;
    public int $timeout = 45;
    public function backoff(): array { return [60, 300, 900]; }
    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        $settings = ConfiguredEmail::settings();
        if (!($settings['enabled'] ?? false) || !($settings['newsletter_enabled'] ?? false)) return;
        DB::transaction(function () {
            $delivery = DB::table('newsletter_deliveries')->where('id', $this->deliveryId)->lockForUpdate()->first();
            if (!$delivery || $delivery->sent_at) return;
            $product = Product::find($delivery->product_id);
            $subscriber = NewsletterSubscriber::find($delivery->subscriber_id);
            if (!$product?->is_store_ready || !$subscriber?->confirmed_at || $subscriber->unsubscribed_at) return;
            $unsubscribe = Seo::url(URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id, 'token' => $subscriber->token], null, false));
            ConfiguredEmail::run(fn () => Mail::to($subscriber->email)->send(new NewProductNewsletter($product, $unsubscribe)));
            DB::table('newsletter_deliveries')->where('id', $this->deliveryId)->update(['sent_at' => now(), 'updated_at' => now()]);
        });
    }
}
