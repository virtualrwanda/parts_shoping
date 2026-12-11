<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Seo;

class SeoController extends Controller
{
    public function robots()
    {
        $body = "User-agent: *\n";
        foreach (['/admin', '/account', '/checkout', '/orders', '/login', '/signup', '/cart', '/wishlist', '/quotes', '/support', '/compare'] as $path) $body .= "Disallow: $path\n";
        return response($body."Sitemap: ".Seo::url('/sitemap.xml')."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function index()
    {
        $urls = [['loc' => Seo::url('/sitemap-pages.xml')]];
        $pages = (int) ceil(Product::storeReady()->count() / 1000);
        for ($page = 1; $page <= $pages; $page++) $urls[] = ['loc' => Seo::url('/sitemap-products-'.$page.'.xml')];
        return $this->xml($urls, true);
    }

    public function pages()
    {
        return $this->xml([['loc' => Seo::url()], ['loc' => Seo::url('/equipment')]]);
    }

    public function products(int $page)
    {
        abort_unless($page > 0 && $page <= max(1, ceil(Product::storeReady()->count() / 1000)), 404);
        $products = Product::storeReady()->orderBy('id')->skip(($page - 1) * 1000)->take(1000)->get(['id', 'updated_at']);
        return $this->xml($products->map(fn ($product) => ['loc' => Seo::url('/products/'.$product->id), 'lastmod' => $product->updated_at->toAtomString()])->all());
    }

    private function xml(array $rows, bool $index = false)
    {
        $root = $index ? 'sitemapindex' : 'urlset';
        $element = $index ? 'sitemap' : 'url';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n<".$root.' xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($rows as $row) {
            $xml .= '<'.$element.'>';
            foreach ($row as $key => $value) $xml .= '<'.$key.'>'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</'.$key.'>';
            $xml .= '</'.$element.'>';
        }
        return response($xml.'</'.$root.'>')->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
