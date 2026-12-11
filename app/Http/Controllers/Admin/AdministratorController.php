<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AdminListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AdministratorController extends Controller
{
    public function index(Request $request)
    {
        return AdminListing::render($request, User::whereIn('role', ['admin', 'super_admin']),
            'admin.administrators.index', 'administrators', ['name', 'email'],
            ['created_at' => 'Registration date', 'name' => 'Name', 'email' => 'Email'],
            ['Name' => fn ($user) => $user->name, 'Email' => fn ($user) => $user->email,
             'Role' => fn ($user) => $user->role, 'Created' => fn ($user) => $user->created_at->toDateTimeString()],
            ['field' => 'role', 'label' => 'Role', 'options' => ['admin' => 'Admin', 'super_admin' => 'Super admin']]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'confirmed', 'max:255', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = User::create([...$data, 'role' => 'admin']);
            $this->record($request, $user, 'created', 'Registered administrator '.$user->email, null, 'admin');
        });
        return redirect()->route('admin.administrators.index')->with('success', 'Administrator registered. They can sign in at /login with their password and a verification code.');
    }

    public function revoke(Request $request, User $administrator)
    {
        DB::transaction(function () use ($request, $administrator) {
            $user = User::whereKey($administrator->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->role === 'admin' && $user->id !== $request->user()->id, 403);
            $user->forceFill(['role' => 'customer', 'remember_token' => Str::random(60)])->save();
            $this->record($request, $user, 'updated', 'Revoked administrator access for '.$user->email, 'admin', 'customer');
        });
        return redirect()->route('admin.administrators.index')->with('success', 'Admin access revoked. This account now has customer access only.');
    }

    private function record(Request $request, User $user, string $action, string $description, ?string $oldRole, string $newRole): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id, 'action' => $action, 'model_type' => User::class,
            'model_id' => $user->id, 'description' => $description,
            'changes' => ['role' => ['old' => $oldRole, 'new' => $newRole]],
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);
    }
}
