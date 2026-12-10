<?php

namespace App\Http\Controllers;

use App\Models\{Order, Product, Quote};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuoteController extends Controller
{
    public function index(Request $request)
    {
        $quotes = Quote::with('product')->where('user_id', $request->user()->id)->latest()->paginate(15);
        return view('shop.quotes', compact('quotes'));
    }
    public function create(Request $request)
    {
        $products = Product::storeReady()->orderBy('name')->get();
        return view('shop.quote-create', compact('products'));
    }
    public function store(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|exists:products,id', 'quantity' => 'required|integer|min:10|max:10000',
            'company' => 'required|string|max:150', 'requirements' => 'required|string|min:10|max:3000']);
        abort_unless(Product::findOrFail($data['product_id'])->is_store_ready, 404);
        Quote::create($data + ['user_id' => $request->user()->id, 'status' => 'requested']);
        return redirect()->route('quotes.index')->with('success', 'Wholesale request sent to the store team. You can follow their response here.');
    }
    public function adminIndex()
    {
        $quotes = Quote::with(['product', 'user'])->latest()->paginate(20);
        return view('admin.quotes', compact('quotes'));
    }
    public function offer(Request $request, Quote $quote)
    {
        $data = $request->validate(['unit_price' => 'required|integer|min:1|max:10000000', 'response' => 'required|string|max:3000',
            'expires_at' => 'required|date|after:now']);
        if ($data['unit_price'] * $quote->quantity + config('shop.shipping') > 99999999) {
            throw ValidationException::withMessages(['unit_price' => 'Quote total exceeds the supported order amount.']);
        }
        DB::transaction(function () use ($quote, $data) {
            $locked = Quote::lockForUpdate()->findOrFail($quote->id);
            abort_if($locked->status === 'accepted', 409);
            $locked->update($data + ['status' => 'quoted']);
        });
        return back()->with('success', 'Offer published to the customer.');
    }
    public function accept(Request $request, Quote $quote)
    {
        abort_unless($quote->user_id === $request->user()->id, 404);
        $data = $request->validate(['shipping_address' => 'required|string|max:2000',
            'payment_method' => ['required', Rule::in(array_keys(ShopController::paymentMethods()))]]);
        $order = DB::transaction(function () use ($quote, $request, $data) {
            $locked = Quote::lockForUpdate()->findOrFail($quote->id);
            if ($locked->order_id) { return Order::findOrFail($locked->order_id); }
            if ($locked->status !== 'quoted' || !$locked->expires_at || $locked->expires_at->isPast()) {
                throw ValidationException::withMessages(['quote' => 'This offer is no longer available. Request an updated quote.']);
            }
            $product = Product::lockForUpdate()->find($locked->product_id);
            if (!$product || !$product->is_store_ready || ($product->type !== 'service' && $product->stock < $locked->quantity)) {
                throw ValidationException::withMessages(['quote' => 'This quantity is not currently available. Contact the store for an updated quote.']);
            }
            $subtotal = $locked->unit_price * $locked->quantity;
            $shipping = $product->type === 'service' ? 0 : config('shop.shipping');
            $order = Order::create(['user_id' => $request->user()->id, 'subtotal' => $subtotal, 'tax' => 0,
                'shipping' => $shipping, 'total' => $subtotal + $shipping, 'status' => 'pending', 'payment_status' => 'unpaid',
                'currency' => 'RWF', 'payment_method' => $data['payment_method'], 'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['shipping_address'], 'notes' => 'Wholesale quote #'.$locked->id]);
            $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'price' => $locked->unit_price,
                'quantity' => $locked->quantity, 'total' => $subtotal]);
            if ($product->type !== 'service') { $product->decrement('stock', $locked->quantity); }
            $locked->update(['status' => 'accepted', 'order_id' => $order->id]);
            return $order;
        });
        return redirect()->route('orders.show', $order)->with('success', 'Wholesale order placed at the quoted price.');
    }
}
