<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    public function run()
    {
        $user = User::first();

        if ($user) {
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'created',
                'model_type' => 'App\Models\Product',
                'model_id' => 1,
                'description' => 'Created new product: Sample Product',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder',
            ]);
        }
    }
}