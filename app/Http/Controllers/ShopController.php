<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopController extends Controller
{
    public static function paymentMethods(): array
    {
        return config('shop.payment_methods') + (\App\Services\Pawapay::available() ? ['pawapay' => 'MTN Mobile Money via pawaPay'] : [])
            + (\App\Services\Momo::available() ? ['mtn_momo' => 'MTN Mobile Money (direct)'] : []);
    }
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|in:vehicle-parts,construction',
            'min_price' => 'nullable|integer|min:0', 'max_price' => 'nullable|integer|min:0',
            'in_stock' => 'nullable|boolean', 'sort' => 'nullable|in:featured,newest,price_asc,price_desc,rating']);
        $search = trim($filters['q'] ?? '');
        $category = $filters['category'] ?? '';
        $query = Product::with('category')->withAvg('reviews', 'rating')->withCount('reviews')->storeReady()
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%');
            }))
            ->when($category, fn ($q) => $q->where('category_type', $category))
            ->when(isset($filters['min_price']), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(int) $filters['min_price']]))
            ->when(isset($filters['max_price']), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(int) $filters['max_price']]))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where(fn ($q) => $q->where('stock', '>', 0)->orWhere('type', 'service')));
        match ($filters['sort'] ?? 'featured') {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'rating' => $query->orderByDesc('reviews_avg_rating'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured'),
        };
        $bannerProducts = (clone $query)->reorder()->where(fn ($q) => $q->where('stock', '>', 0)->orWhere('type', 'service'))
            ->inRandomOrder()->limit(3)->get();
        $products = $query->orderByDesc('id')->paginate(12)->withQueryString();
        $equipmentListings = DB::table('machine_listings')->whereNull('deleted_at')->orderBy('name')->get();
        $heroSlides = \App\Models\HeroSlide::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $heroSettings = DB::table('hero_settings')->find(1);
        return view('shop.home', compact('products', 'search', 'category', 'bannerProducts', 'equipmentListings', 'heroSlides', 'heroSettings'));
    }

    private function cartLines(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::storeReady()->whereIn('id', array_keys($cart))->get();
        $lines = [];
        foreach ($products as $product) {
            $quantity = (int) $cart[$product->id];
            $price = (int) round($product->sale_price ?? $product->price);
            $lines[] = compact('product', 'quantity', 'price') + ['total' => $price * $quantity];
        }
        return $lines;
    }

    public function cart(Request $request)
    {
        $lines = $this->cartLines($request);
        $subtotal = array_sum(array_column($lines, 'total'));
        return view('shop.cart', compact('lines', 'subtotal'));
    }

    public function applyCoupon(Request $request)
    {
        $code = strtoupper(trim($request->validate(['code' => 'required|string|max:40'])['code']));
        $coupon = \App\Models\Coupon::where('code', $code)->first();
        if (!$coupon) { throw ValidationException::withMessages(['coupon' => 'This discount code is unavailable.']); }
        $subtotal = array_sum(array_column($this->cartLines($request), 'total'));
        if (!$subtotal) { throw ValidationException::withMessages(['coupon' => 'Add items to your cart first.']); }
        $coupon->discountFor($subtotal);
        $request->session()->put('coupon', $code);
        return back()->with('success', 'Discount code applied. The final discount is confirmed at checkout.');
    }

    public function removeCoupon(Request $request)
    {
        $request->session()->forget('coupon');
        return back()->with('success', 'Discount code removed.');
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_store_ready, 404);
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:99']);
        $cart = $request->session()->get('cart', []);
        $quantity = ($cart[$product->id] ?? 0) + $data['quantity'];
        if ($quantity > 99 || ($product->type !== 'service' && $quantity > $product->stock)) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is unavailable.']);
        }
        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);
        return back()->with('success', 'Added to your cart.');
    }

    public function updateCart(Request $request, Product $product)
    {
        $quantity = (int) $request->validate(['quantity' => 'required|integer|min:0|max:99'])['quantity'];
        $cart = $request->session()->get('cart', []);
        if ($quantity && (!$product->is_store_ready || ($product->type !== 'service' && $quantity > $product->stock))) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is unavailable.']);
        }
        if ($quantity) { $cart[$product->id] = $quantity; } else { unset($cart[$product->id]); }
        $request->session()->put('cart', $cart);
        return redirect()->route('cart');
    }

    public function checkout(Request $request)
    {
        $lines = $this->cartLines($request);
        if (!$lines) { return redirect()->route('cart')->with('error', 'Add products before checkout.'); }
        $subtotal = array_sum(array_column($lines, 'total'));
        $shipping = collect($lines)->contains(fn ($line) => $line['product']->type !== 'service') ? config('shop.shipping') : 0;
        $discount = 0;
        if ($code = $request->session()->get('coupon')) {
            $coupon = \App\Models\Coupon::where('code', $code)->first();
            try {
                if (!$coupon) { throw ValidationException::withMessages(['coupon' => 'Discount code no longer available.']); }
                $discount = $coupon->discountFor($subtotal);
            } catch (ValidationException $e) {
                $request->session()->forget('coupon');
                return redirect()->route('cart')->withErrors($e->errors());
            }
        }
        $addresses = \App\Models\Address::where('user_id', $request->user()->id)->get();
        $request->session()->put('checkout_token', (string) Str::uuid());
        return view('shop.checkout', compact('lines', 'subtotal', 'shipping', 'discount', 'addresses'));
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'shipping_address' => 'required_without:address_id|nullable|string|max:2000',
            'address_id' => ['nullable', Rule::exists('addresses', 'id')->where('user_id', $request->user()->id)],
            'notes' => 'nullable|string|max:2000',
            'payment_method' => ['required', Rule::in(array_keys(self::paymentMethods()))],
            'checkout_token' => 'required|uuid',
        ]);
        $order = DB::transaction(function () use ($request, $data) {
            // Serialize submissions for this customer and make retries idempotent.
            \App\Models\User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $existing = Order::where('checkout_token', $data['checkout_token'])->where('user_id', $request->user()->id)->first();
            if ($existing) { return $existing; }
            abort_unless(hash_equals((string) $request->session()->get('checkout_token'), $data['checkout_token']), 419);
            $cart = $request->session()->get('cart', []);
            if (!$cart) { throw ValidationException::withMessages(['cart' => 'Your cart is empty.']); }
            $products = Product::whereIn('id', array_keys($cart))->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== count($cart)) { throw ValidationException::withMessages(['cart' => 'A product is no longer available.']); }
            $subtotal = 0;
            $physical = false;
            foreach ($products as $product) {
                $qty = (int) $cart[$product->id];
                if (!$product->is_store_ready || $qty < 1 || $qty > 99 || ($product->type !== 'service' && $product->stock < $qty)) {
                    throw ValidationException::withMessages(['cart' => $product->name.' is unavailable in the requested quantity.']);
                }
                $subtotal += (int) round($product->sale_price ?? $product->price) * $qty;
                $physical = $physical || $product->type !== 'service';
            }
            $shipping = $physical ? config('shop.shipping') : 0;
            if ($subtotal + $shipping > 99999999) {
                throw ValidationException::withMessages(['cart' => 'This order exceeds the supported amount. Contact us for a wholesale quote.']);
            }
            $discount = 0;
            $coupon = null;
            if ($code = $request->session()->get('coupon')) {
                $coupon = \App\Models\Coupon::where('code', $code)->lockForUpdate()->first();
                if (!$coupon) { throw ValidationException::withMessages(['coupon' => 'Discount code no longer available.']); }
                $discount = $coupon->discountFor($subtotal);
                $coupon->increment('used');
            }
            $address = !empty($data['address_id'])
                ? \App\Models\Address::where('user_id', $request->user()->id)->findOrFail($data['address_id'])->formatted
                : $data['shipping_address'];
            $order = Order::create([
                'user_id' => $request->user()->id, 'subtotal' => $subtotal, 'tax' => 0,
                'shipping' => $shipping, 'total' => $subtotal + $shipping - $discount,
                'discount' => $discount, 'coupon_code' => $coupon?->code,
                'status' => 'pending', 'payment_status' => $subtotal + $shipping - $discount === 0 ? 'paid' : 'unpaid', 'currency' => 'RWF',
                'payment_method' => $data['payment_method'], 'shipping_address' => $address,
                'billing_address' => $address, 'notes' => $data['notes'] ?? null,
                'checkout_token' => $data['checkout_token'],
            ]);
            foreach ($products as $product) {
                $qty = (int) $cart[$product->id];
                $price = (int) round($product->sale_price ?? $product->price);
                $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name,
                    'price' => $price, 'quantity' => $qty, 'total' => $price * $qty]);
                if ($product->type !== 'service') { $product->decrement('stock', $qty); }
            }
            return $order;
        });
        $request->session()->forget(['cart', 'checkout_token', 'coupon']);
        $message = (float) $order->total === 0.0 ? 'Order confirmed. No payment is due.'
            : (in_array($order->payment_method, ['pawapay', 'mtn_momo'], true) ? 'Order placed. Complete your mobile money payment below.' : 'Order placed. Payment is due on delivery.');
        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    public function orders(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(10);
        return view('shop.orders', compact('orders'));
    }

    public function order(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items');
        return view('shop.order', compact('order'));
    }
}
