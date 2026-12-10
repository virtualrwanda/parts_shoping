<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'amount', 'minimum_subtotal', 'usage_limit', 'is_active', 'expires_at'];
    protected $casts = ['expires_at' => 'datetime', 'is_active' => 'boolean'];

    public function discountFor(int $subtotal): int
    {
        if (!$this->is_active || $this->expires_at->isPast() || $this->used >= $this->usage_limit || $subtotal < $this->minimum_subtotal) {
            throw \Illuminate\Validation\ValidationException::withMessages(['coupon' => 'This code is unavailable or its minimum spend has not been met.']);
        }
        return min((int) $this->amount, $subtotal);
    }
}
