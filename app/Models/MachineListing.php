<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MachineListing extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = ['name', 'machine', 'hourly_rate', 'daily_rate', 'image'];
}
