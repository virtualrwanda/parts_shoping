<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = ['user_id', 'label', 'recipient', 'phone', 'district', 'sector', 'street'];
    public function getFormattedAttribute(): string
    {
        return implode(', ', [$this->recipient, $this->phone, $this->district, $this->sector, $this->street]);
    }
}
