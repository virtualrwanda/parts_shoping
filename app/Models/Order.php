<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'order_number', 'user_id', 'subtotal', 'tax', 'shipping',
        'total', 'status', 'payment_status', 'payment_method',
        'shipping_address', 'billing_address', 'notes', 'currency', 'checkout_token',
        'momo_reference', 'momo_phone', 'momo_status',
        'pawapay_deposit_id', 'pawapay_phone', 'pawapay_provider', 'pawapay_status', 'discount', 'coupon_code'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Automatically generate order number
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($order) {
            $order->order_number = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(12));
        });
    }
}
