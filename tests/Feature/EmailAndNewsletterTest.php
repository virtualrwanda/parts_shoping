<?php
namespace Tests\Feature;

use App\Jobs\SendProductNewsletter;
use App\Mail\{NewsletterConfirmation, NewProductNewsletter};
use App\Models\{EmailSetting, NewsletterSubscriber, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Mail, Queue};
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailAndNewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function configuration(array $extra = []): array
    {
        return array_merge(['enabled' => true, 'newsletter_enabled' => true, 'host' => 'smtp.example.test', 'port' => 587,
            'scheme' => 'smtp', 'username' => 'sender@example.test', 'password' => 'private-smtp-password',
            'from_address' => 'sender@example.test', 'from_name' => 'PSS'], $extra);
    }

    private function configure(array $extra = []): void
    {
        EmailSetting::findOrFail(1)->forceFill(['configuration' => $this->configuration($extra)])->save();
    }

    private function subscriber(array $extra = []): NewsletterSubscriber
    {
        return NewsletterSubscriber::create(array_merge(['email' => fake()->unique()->safeEmail(),
            'token' => Str::random(64), 'confirmed_at' => now()], $extra));
    }

    private function product(): Product
    {
        return Product::create(['name' => 'New brake set', 'slug' => Str::uuid(), 'sku' => Str::uuid(),
            'description' => 'Reliable new product.', 'price' => 25000, 'stock' => 4, 'is_active' => true, 'images' => ['one.jpg', 'two.jpg']]);
    }

    public function test_only_super_admin_can_configure_email_and_credentials_are_encrypted(): void
    {
        foreach (['customer', 'admin'] as $role) {
            $this->asVerifiedAdmin(User::factory()->create(['role' => $role]));
            $this->get('/admin/email-settings')->assertForbidden();
            $this->put('/admin/email-settings', [])->assertForbidden();
            $this->post('/admin/email-settings/test')->assertForbidden();
        }
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $data = $this->configuration(); unset($data['password']); $data['smtp_password'] = 'private-smtp-password';
        $this->put('/admin/email-settings', $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.email.edit'));
        $this->assertStringNotContainsString('private-smtp-password', DB::table('email_settings')->value('configuration'));
        $this->get('/admin/email-settings')->assertOk()->assertDontSee('private-smtp-password');
        $data['smtp_password'] = '';
        $this->put('/admin/email-settings', $data)->assertSessionHasNoErrors();
        $this->assertSame('private-smtp-password', EmailSetting::findOrFail(1)->configuration['password']);
        $data['smtp_password'] = 'do-not-flash'; $data['host'] = 'https://invalid';
        $this->put('/admin/email-settings', $data)->assertSessionHasErrors('host')->assertSessionMissing('_old_input.smtp_password');
    }

    public function test_saved_smtp_configuration_delivers_otp_instead_of_local_code(): void
    {
        $this->configure();
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['mail.default' => 'log']);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Strong!Password123']);
        $code = null;
        Mail::shouldReceive('purge')->andReturnNull();
        Mail::shouldReceive('raw')->once()->andReturnUsing(function ($text) use (&$code) {
            $this->assertSame('smtp.example.test', config('mail.mailers.managed_smtp.host'));
            preg_match('/code is (\d{6})/', $text, $match); $code = $match[1];
        });
        $this->post('/login', ['email' => $admin->email, 'password' => 'Strong!Password123'])
            ->assertRedirect(route('admin-code'))->assertSessionMissing('local_admin_code');
        $this->assertSame('log', config('mail.default'));
        $this->post('/login/code', ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_subscription_requires_consent_and_email_confirmation_and_supports_unsubscribe(): void
    {
        $this->configure(); Mail::fake();
        $this->post('/newsletter', ['newsletter_email' => 'reader@example.test'])->assertSessionHasErrors('newsletter_consent');
        $this->post('/newsletter', ['newsletter_email' => 'READER@example.test', 'newsletter_consent' => '1'])->assertSessionHasNoErrors();
        $subscriber = NewsletterSubscriber::where('email', 'reader@example.test')->firstOrFail();
        $url = null;
        Mail::assertSent(NewsletterConfirmation::class, function ($mail) use (&$url) { $url = $mail->confirmationUrl; return $mail->hasTo('reader@example.test'); });
        $this->get($url)->assertOk();
        $this->assertNull($subscriber->fresh()->confirmed_at);
        $this->post($url)->assertRedirect(route('shop.home'));
        $this->assertNotNull($subscriber->fresh()->confirmed_at);
        $unsubscribe = \App\Support\Seo::url(\Illuminate\Support\Facades\URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id, 'token' => $subscriber->token], null, false));
        $this->get($unsubscribe)->assertOk();
        $this->assertNull($subscriber->fresh()->unsubscribed_at);
        $this->post($unsubscribe)->assertRedirect(route('shop.home'));
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
        $this->get($url)->assertForbidden();
    }

    public function test_new_product_queues_confirmed_subscribers_only_and_delivery_is_not_repeated(): void
    {
        $this->configure(); Queue::fake(); Mail::fake();
        $reader = $this->subscriber();
        $this->subscriber(['confirmed_at' => null]);
        $this->subscriber(['unsubscribed_at' => now()]);
        $product = $this->product();
        Queue::assertPushed(SendProductNewsletter::class, 1);
        $this->assertDatabaseCount('newsletter_deliveries', 1);
        $delivery = DB::table('newsletter_deliveries')->first();
        (new SendProductNewsletter($delivery->id))->handle();
        (new SendProductNewsletter($delivery->id))->handle();
        Mail::assertSent(NewProductNewsletter::class, fn ($mail) => $mail->hasTo($reader->email) && str_contains($mail->unsubscribeUrl, '/newsletter/unsubscribe/'));
        Mail::assertSentCount(1);
        $product->update(['name' => 'Edited name']);
        Queue::assertPushed(SendProductNewsletter::class, 1);
    }

    public function test_unsubscribing_before_worker_delivery_prevents_promotion(): void
    {
        $this->configure(); Queue::fake(); Mail::fake();
        $reader = $this->subscriber(); $this->product();
        $reader->update(['unsubscribed_at' => now()]);
        (new SendProductNewsletter(DB::table('newsletter_deliveries')->value('id')))->handle();
        Mail::assertNothingSent();
    }

    public function test_drafts_wait_for_publication_and_old_products_are_not_announced_retroactively(): void
    {
        $this->configure(['enabled' => false, 'newsletter_enabled' => false]); Queue::fake();
        $old = $this->product();
        $this->configure(); $this->subscriber();
        $old->update(['name' => 'Old product edited']);
        Queue::assertNothingPushed();
        $draft = Product::create(['name' => 'Draft', 'slug' => 'draft', 'sku' => 'DRAFT-NEWS', 'description' => 'Draft item',
            'price' => 1000, 'stock' => 1, 'is_active' => false, 'images' => ['one.jpg', 'two.jpg']]);
        Queue::assertNothingPushed();
        $draft->update(['is_active' => true]);
        Queue::assertPushed(SendProductNewsletter::class, 1);
    }

    public function test_test_email_uses_only_the_current_super_admin_recipient(): void
    {
        $this->configure(['enabled' => false, 'newsletter_enabled' => false]);
        $super = User::factory()->create(['role' => 'super_admin']);
        $this->asVerifiedAdmin($super);
        Mail::shouldReceive('purge')->andReturnNull();
        Mail::shouldReceive('raw')->once()->andReturnUsing(function ($text, $callback) use ($super) {
            $message = new \Illuminate\Mail\Message(new \Symfony\Component\Mime\Email()); $callback($message);
            $this->assertSame($super->email, $message->getSymfonyMessage()->getTo()[0]->getAddress());
            $this->assertSame('managed_smtp', config('mail.default'));
        });
        $this->post('/admin/email-settings/test', ['email' => 'someone-else@example.test'])->assertRedirect()->assertSessionHas('success');
    }
}
