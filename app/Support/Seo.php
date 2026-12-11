<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Seo
{
    public static function url(string $path = '/'): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function indexable(Request $request): bool
    {
        return $request->routeIs('shop.home', 'shop.product', 'equipment.index')
            && (!$request->query() || ($request->routeIs('shop.home') && !array_diff(array_keys($request->query()), ['page'])));
    }

    public static function metadata(Request $request): array
    {
        $brand = 'PSS AUTO AND CONSTRUCTION GROUP LTD';
        $title = 'Vehicle parts & construction supplies in Rwanda | '.$brand;
        $description = 'Shop vehicle parts and construction essentials in Rwanda. Compare products, view prices in RWF and book construction equipment with '.$brand.'.';
        $canonical = self::url($request->getPathInfo());
        if ($request->routeIs('shop.home') && $request->integer('page') > 1) $canonical .= '?page='.$request->integer('page');
        $schema = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $brand, 'url' => self::url(), 'logo' => self::url('/images/pss-logo.png')];
        $image = self::url('/images/pss-logo.png');
        if ($request->routeIs('equipment.index')) {
            $title = 'Construction equipment bookings in Rwanda | '.$brand;
            $description = 'Browse construction machines and request equipment bookings in Rwanda. See available machines and hourly or daily rates in RWF.';
        }
        $product = $request->route('product');
        if ($request->routeIs('shop.product') && $product instanceof Product) {
            $title = $product->name.' | '.$brand;
            $description = Str::limit(preg_replace('/\s+/u', ' ', trim(strip_tags($product->description ?? ''))), 155, '…');
            $images = collect($product->images ?? [])->map(fn ($path) => self::url('/storage/'.$path))->all();
            $image = $images[0] ?? null;
            $schema = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name,
                'description' => $description, 'sku' => $product->sku, 'image' => $images,
                'offers' => ['@type' => 'Offer', 'url' => $canonical, 'priceCurrency' => 'RWF',
                    'price' => number_format((float) ($product->sale_price ?? $product->price), 0, '.', ''),
                    'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'seller' => ['@type' => 'Organization', 'name' => $brand]]];
        }
        return compact('title', 'description', 'canonical', 'image', 'schema');
    }
}
