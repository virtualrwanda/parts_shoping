<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('shop:admin {--super : Create or promote a super administrator}', function () {
    $email = strtolower(trim((string) $this->ask('Admin email')));
    $name = $this->ask('Admin name');
    $password = $this->secret('Password (12+ characters, upper/lowercase, number and symbol)');
    $confirmation = $this->secret('Confirm password');
    $validator = \Illuminate\Support\Facades\Validator::make([
        'email' => $email, 'name' => $name, 'password' => $password, 'password_confirmation' => $confirmation,
    ], [
        'email' => 'required|email|max:255', 'name' => 'required|string|max:100',
        'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(12)->mixedCase()->numbers()->symbols()],
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) { $this->error($error); }
        return 1;
    }
    $existing = \App\Models\User::where('email', $email)->first();
    $role = $this->option('super') || $existing?->isSuperAdmin() ? 'super_admin' : 'admin';
    \App\Models\User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role' => $role]);
    $this->info(($role === 'super_admin' ? 'Super admin' : 'Admin').' account saved. Sign in at /login.');
    return 0;
})->purpose('Create or update a shop administrator with a strong password');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
