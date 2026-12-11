<?php
namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use LogsActivity;
    protected $fillable = ['eyebrow', 'headline', 'accent', 'description', 'caption', 'template', 'image', 'image_alt',
        'primary_label', 'primary_target', 'secondary_label', 'secondary_target', 'sort_order', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public const TEMPLATES = ['illustration' => 'Original illustration', 'split' => 'Text + image', 'banner' => 'Wide image banner', 'centered' => 'Centered announcement'];
    public const TARGETS = ['shop' => 'Product collection', 'rentals' => 'Rental section', 'equipment' => 'Equipment booking page',
        'vehicle-parts' => 'Vehicle parts', 'construction' => 'Construction supplies', 'quotes' => 'Wholesale quotes'];

    public static function link(?string $target): string
    {
        return match ($target) {
            'rentals' => route('shop.home').'#rental-equipment', 'equipment' => route('equipment.index'),
            'vehicle-parts', 'construction' => route('shop.home', ['category' => $target]).'#shop',
            'quotes' => route('quotes.index'), default => route('shop.home').'#shop',
        };
    }
}
