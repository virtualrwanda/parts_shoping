<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_admin_roles_can_verify_and_access_dashboard(): void
    {
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['mail.default' => 'log']);
        foreach (['admin', 'super_admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'password' => 'Strong!Password123']);
            $this->post('/login', ['email' => $user->email, 'password' => 'Strong!Password123'])
                ->assertRedirect(route('admin-code'));
            $this->assertGuest();
            $code = session('local_admin_code');
            $this->get('/login/code')->assertOk()->assertSee($code);
            $this->post('/login/code', ['code' => '000000'])->assertSessionHasErrors('code');
            $this->post('/login/code', ['code' => $code])->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertFalse(session()->has('local_admin_code'));
            $this->get('/admin')->assertOk();
            $this->post('/logout');
        }
    }

    public function test_production_log_mailer_cannot_authenticate_or_expose_code(): void
    {
        $this->app->instance('env', 'production');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['mail.default' => 'log']);
        $user = User::factory()->create(['role' => 'super_admin', 'password' => 'Strong!Password123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'Strong!Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertFalse(session()->has('otp_key'));
        $this->assertFalse(session()->has('local_admin_code'));
    }

    public function test_email_code_can_only_be_used_once(): void
    {
        config(['mail.default' => 'smtp']);
        $code = null;
        Mail::shouldReceive('raw')->once()->andReturnUsing(function ($message) use (&$code) {
            preg_match('/code is (\d{6})/', $message, $matches);
            $code = $matches[1];
        });
        $user = User::factory()->create(['role' => 'super_admin', 'password' => 'Strong!Password123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'Strong!Password123'])
            ->assertRedirect(route('admin-code'));
        $key = session('otp_key');
        $this->assertGuest();
        $this->assertFalse(session()->has('local_admin_code'));
        $this->post('/login/code', ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->withSession(['otp_key' => $key])->post('/login/code', ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_super_admin_requires_verification(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($user)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
