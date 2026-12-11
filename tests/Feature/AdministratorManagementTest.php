<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministratorManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge(['name' => 'New Admin', 'email' => 'NEWADMIN@example.com',
            'password' => 'Strong!Password123', 'password_confirmation' => 'Strong!Password123'], $extra);
    }

    public function test_super_admin_can_register_admin_without_escalating_submitted_role(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $this->asVerifiedAdmin($super)->get('/admin/administrators')->assertOk()->assertSee('Register an administrator');
        $this->post('/admin/administrators', $this->payload(['role' => 'super_admin']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.administrators.index'));
        $admin = User::where('email', 'newadmin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Strong!Password123', $admin->password));
        $log = ActivityLog::where('model_type', User::class)->where('model_id', $admin->id)->firstOrFail();
        $this->assertSame($super->id, $log->user_id);
        $this->assertStringNotContainsString('Strong!Password123', $log->toJson());
    }

    public function test_regular_admin_and_customer_cannot_manage_administrators(): void
    {
        $target = User::factory()->create(['role' => 'admin']);
        foreach (['admin', 'customer'] as $role) {
            $this->asVerifiedAdmin(User::factory()->create(['role' => $role]));
            $this->get('/admin/administrators')->assertForbidden();
            $this->get('/admin/administrators?export=csv')->assertForbidden();
            $this->post('/admin/administrators', $this->payload())->assertForbidden();
            $this->patch('/admin/administrators/'.$target->id.'/revoke')->assertForbidden();
        }
        $this->assertSame('admin', $target->fresh()->role);
        $this->assertDatabaseMissing('users', ['email' => 'newadmin@example.com']);
    }

    public function test_revocation_removes_access_and_preserves_account_password(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'remember_token' => 'old-token']);
        $password = $admin->password;
        $this->asVerifiedAdmin($super)->patch('/admin/administrators/'.$admin->id.'/revoke')
            ->assertRedirect(route('admin.administrators.index'));
        $this->assertSame('customer', $admin->fresh()->role);
        $this->assertSame($password, $admin->fresh()->password);
        $this->assertNotSame('old-token', $admin->fresh()->remember_token);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $super->id, 'model_id' => $admin->id, 'action' => 'updated']);
        // A previously verified session must no longer authorize admin requests.
        $this->asVerifiedAdmin($admin->fresh())->get('/admin/products')->assertForbidden();
        $this->get('/account')->assertOk();
    }

    public function test_super_admin_accounts_and_customer_accounts_cannot_be_revoked(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $otherSuper = User::factory()->create(['role' => 'super_admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->asVerifiedAdmin($super);
        foreach ([$super, $otherSuper, $customer] as $target) {
            $this->patch('/admin/administrators/'.$target->id.'/revoke')->assertForbidden();
            $this->assertSame($target->role, $target->fresh()->role);
        }
    }

    public function test_registration_rejects_duplicate_email_and_weak_password(): void
    {
        $existing = User::factory()->create(['email' => 'newadmin@example.com', 'role' => 'customer']);
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->post('/admin/administrators', $this->payload())->assertSessionHasErrors('email');
        $this->assertSame('customer', $existing->fresh()->role);
        $this->post('/admin/administrators', $this->payload(['email' => 'different@example.com', 'password' => 'weak', 'password_confirmation' => 'weak']))
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'different@example.com']);
    }

    public function test_unverified_super_admin_cannot_manage_accounts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post('/admin/administrators', $this->payload())->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'newadmin@example.com']);
    }
}
