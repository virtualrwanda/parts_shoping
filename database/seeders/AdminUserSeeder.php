<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        if (app()->environment('production') && !env('ADMIN_PASSWORD')) {
            throw new \RuntimeException('Set ADMIN_PASSWORD before seeding a production admin.');
        }
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@shop.com')], [
            'name' => 'Admin User',
            'password' => Hash::make(env('ADMIN_PASSWORD') ?: \Illuminate\Support\Str::random(32)),
            'role' => 'admin',
        ]);
    }
}
