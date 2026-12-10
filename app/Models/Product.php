<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, LogsActivity;  // Add LogsActivity trait

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'sale_price',
        'sku', 'stock', 'type', 'category_type', 'specifications',
        'images', 'is_featured', 'is_active', 'category_id'
    ];

    protected $casts = [
        'specifications' => 'array',
        'images' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function scopeStoreReady($query)
    {
        return $query->where('is_active', true)->whereJsonLength('images', 2)
            ->whereNotNull('description')->where('description', '!=', '');
    }

    public function getIsStoreReadyAttribute(): bool
    {
        return $this->is_active && count($this->images ?? []) === 2 && trim(strip_tags($this->description ?? '')) !== '';
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFormattedPriceAttribute()
    {
        return \App\Support\Money::format($this->price);
    }

    public function getDiscountPercentageAttribute()
    {
        if ($this->sale_price && $this->sale_price < $this->price) {
            return round((($this->price - $this->sale_price) / $this->price) * 100);
        }
        return 0;
    }

    public function getPrimaryImageAttribute()
    {
        if ($this->images && count($this->images) > 0) {
            return asset('storage/' . $this->images[0]);
        }
        return asset('images/no-image.png');
    }

    public function getImageUrlsAttribute()
    {
        if ($this->images) {
            return collect($this->images)->map(function($image) {
                return asset('storage/' . $image);
            })->toArray();
        }
        return [];
    }

    // Get activity summary
    public function getActivitySummaryAttribute()
    {
        $logs = $this->activityLogs()->latest()->take(5)->get();
        return $logs->map(function($log) {
            return [
                'action' => $log->action,
                'user' => $log->user ? $log->user->name : 'System',
                'description' => $log->description,
                'time' => $log->created_at->diffForHumans()
            ];
        });
    }
}
