<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_clears_session_and_prevents_access_for_all_roles(): void
    {
        foreach (['customer', 'admin', 'super_admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $key = 'logout-challenge-'.$user->id;
            Cache::put($key, ['pending-code'], 300);
            $this->actingAs($user)->withSession([
                'admin_verified_id' => $user->id, 'otp_key' => $key, 'local_admin_code' => '123456',
                'cart' => [1 => 2], 'checkout_token' => 'old-checkout-token', '_token' => 'old-csrf-token',
            ]);
            $oldSession = session()->getId();
            $this->post('/logout')->assertRedirect(route('shop.home'))
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertSessionMissing(['admin_verified_id', 'otp_key', 'local_admin_code', 'cart', 'checkout_token']);
            $this->assertGuest();
            $this->assertFalse(Cache::has($key));
            $this->assertNotSame($oldSession, session()->getId());
            $this->assertNotSame('old-csrf-token', session()->token());
            foreach (['/admin', '/admin/payment-settings', '/admin/administrators', '/account', '/orders', '/checkout'] as $url) {
                $this->get($url)->assertRedirect(route('login'));
            }
            $this->get('/')->assertOk();
        }
    }

    public function test_logout_expires_remember_cookie_and_rotates_remember_token(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'remember_token' => 'old-remember-token']);
        Auth::login($user, true);
        $cookie = Auth::guard()->getRecallerName();
        $this->withCookie($cookie, $user->id.'|'.$user->remember_token.'|'.$user->password)
            ->post('/logout')->assertRedirect(route('shop.home'))->assertCookieExpired($cookie);
        $this->assertGuest();
        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
    }

    public function test_admin_pages_are_not_cached_and_logout_is_post_only(): void
    {
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->get('/admin')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Log out');
        $this->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();
    }
}
