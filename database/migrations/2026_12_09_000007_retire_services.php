<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('products')->whereIn('category_type', ['car-wash', 'heavy-machine-rental', 'heavy-machinery-rental'])
            ->orWhere(function ($query) {
                $query->where('type', 'service')->where(function ($names) {
                    $names->where('name', 'like', '%heavy%rent%')->orWhere('name', 'like', '%rent%heavy%');
                });
            })->update(['is_active' => false]);
        DB::table('categories')->whereIn('slug', ['basic-wash','premium-wash','full-detailing','ceramic-coating','heavy-machine-rental','heavy-machinery-rental'])->update(['is_active' => false]);
    }

    public function down(): void {}
};
