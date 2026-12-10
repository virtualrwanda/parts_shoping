<?php

namespace App\Http\Controllers;

use App\Models\{Address, Order, Product, Review};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function product(Request $request, Product $product)
    {
        abort_unless($product->is_store_ready, 404);
        $reviews = $product->reviews()->with('user')->latest()->paginate(10);
        $product->loadAvg('reviews', 'rating')->loadCount('reviews');
        $related = Product::storeReady()->where('id', '!=', $product->id)->where('category_type', $product->category_type)->limit(4)->get();
        $recentIds = $request->session()->get('recent_products', []);
        $recent = Product::storeReady()->whereIn('id', $recentIds)->where('id', '!=', $product->id)->limit(4)->get();
        $request->session()->put('recent_products', array_slice(array_values(array_unique([$product->id, ...$recentIds])), 0, 12));
        $canReview = $request->user() && $this->hasPurchased($request->user()->id, $product->id);
        $saved = $request->user() && DB::table('wishlists')->where('user_id', $request->user()->id)->where('product_id', $product->id)->exists();
        return view('shop.product', compact('product', 'reviews', 'related', 'recent', 'canReview', 'saved'));
    }

    private function hasPurchased(int $userId, int $productId): bool
    {
        return Order::where('user_id', $userId)->where('status', 'delivered')
            ->whereHas('items', fn ($query) => $query->where('product_id', $productId))->exists();
    }

    public function review(Request $request, Product $product)
    {
        abort_unless($product->is_store_ready && $this->hasPurchased($request->user()->id, $product->id), 403);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'title' => 'required|string|max:120', 'body' => 'required|string|min:10|max:3000']);
        Review::updateOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id], $data);
        return back()->with('success', 'Your verified-purchase review has been saved.');
    }

    public function wishlist(Request $request)
    {
        $products = Product::storeReady()->whereIn('id', DB::table('wishlists')->where('user_id', $request->user()->id)->select('product_id'))->latest()->paginate(12);
        return view('shop.wishlist', compact('products'));
    }

    public function save(Request $request, Product $product)
    {
        abort_unless($product->is_store_ready, 404);
        DB::table('wishlists')->insertOrIgnore(['user_id' => $request->user()->id, 'product_id' => $product->id, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Saved to your wishlist.');
    }

    public function unsave(Request $request, Product $product)
    {
        DB::table('wishlists')->where('user_id', $request->user()->id)->where('product_id', $product->id)->delete();
        return back()->with('success', 'Removed from your wishlist.');
    }

    public function compare(Request $request)
    {
        $products = Product::storeReady()->whereIn('id', $request->session()->get('compare', []))->get();
        return view('shop.compare', compact('products'));
    }

    public function addComparison(Request $request, Product $product)
    {
        abort_unless($product->is_store_ready, 404);
        $ids = $request->session()->get('compare', []);
        $ids = Product::storeReady()->whereIn('id', $ids)->pluck('id')->all();
        if (!in_array($product->id, $ids)) {
            if (count($ids) >= 4) { throw ValidationException::withMessages(['compare' => 'Compare up to four products. Remove one first.']); }
            $ids[] = $product->id;
        }
        $request->session()->put('compare', $ids);
        return redirect()->route('compare');
    }

    public function removeComparison(Request $request, Product $product)
    {
        $request->session()->put('compare', array_values(array_diff($request->session()->get('compare', []), [$product->id])));
        return back();
    }

    public function account(Request $request)
    {
        $addresses = Address::where('user_id', $request->user()->id)->latest()->get();
        return view('shop.account', compact('addresses'));
    }

    public function saveAddress(Request $request)
    {
        $data = $request->validate(['label' => 'required|string|max:50', 'recipient' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^(?:\+?250|0)7[2389][0-9]{7}$/'],
            'district' => 'required|string|max:100', 'sector' => 'required|string|max:100', 'street' => 'required|string|max:255']);
        DB::transaction(function () use ($request, $data) {
            \App\Models\User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (Address::where('user_id', $request->user()->id)->count() >= 10) {
                throw ValidationException::withMessages(['address' => 'You can save up to ten addresses.']);
            }
            Address::create($data + ['user_id' => $request->user()->id]);
        });
        return back()->with('success', 'Address saved.');
    }

    public function deleteAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();
        return back()->with('success', 'Address removed.');
    }

    public function reorder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $cart = $request->session()->get('cart', []);
        foreach ($order->items as $item) {
            $product = $item->product;
            $quantity = ($cart[$item->product_id] ?? 0) + $item->quantity;
            if (!$product || !$product->is_store_ready || $quantity > 99 || ($product->type !== 'service' && $quantity > $product->stock)) {
                throw ValidationException::withMessages(['reorder' => 'Some products are unavailable in the requested quantity. Your cart has not changed.']);
            }
            $cart[$product->id] = $quantity;
        }
        $request->session()->put('cart', $cart);
        return redirect()->route('cart')->with('success', 'Items added at current prices. Review your cart before checkout.');
    }
}
