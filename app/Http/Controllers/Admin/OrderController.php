<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return \App\Support\AdminListing::render($request, Order::with('user'), 'admin.orders.index', 'orders',
            ['order_number', 'user.name', 'user.email'],
            ['created_at' => 'Order date', 'total' => 'Total amount', 'status' => 'Order status'],
            ['Order' => fn ($o) => $o->order_number, 'Customer' => fn ($o) => $o->user?->name ?? 'Guest',
             'Email' => fn ($o) => $o->user?->email, 'Total (RWF)' => fn ($o) => $o->total,
             'Status' => fn ($o) => $o->status, 'Payment' => fn ($o) => $o->payment_status,
             'Created' => fn ($o) => $o->created_at->toDateTimeString()],
            ['field' => 'status', 'label' => 'Order status', 'options' => array_combine(
                ['pending', 'processing', 'shipped', 'delivered', 'cancelled'],
                ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'])],
            ['Order value (RWF)' => 'total']);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = User::where('role', 'customer')->get();
        $products = Product::where('is_active', true)->where(function ($query) {
            $query->where('stock', '>', 0)->orWhere('type', 'service');
        })->get();
        return view('admin.orders.create', compact('customers', 'products'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'shipping_address' => 'required|string',
            'payment_method' => 'required|string',
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $hasPhysicalProduct = false;

            // Calculate subtotal and validate stock
            $itemsData = [];
            foreach ($request->items as $item) {
                $product = Product::where('is_active', true)->lockForUpdate()->findOrFail($item['product_id']);
                
                if ($product->type != 'service') {
                    $hasPhysicalProduct = true;
                    if ($product->stock < $item['quantity']) {
                        throw new \Exception("Insufficient stock for product: " . $product->name);
                    }
                }

                $price = (int) round($product->sale_price ?? $product->price);
                $lineTotal = $price * $item['quantity'];
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $price,
                    'quantity' => $item['quantity'],
                    'total' => $lineTotal,
                    'product_ref' => $product // reference to update stock later
                ];
            }

            $tax = 0; // Catalog prices include applicable taxes.
            $shipping = $hasPhysicalProduct ? config('shop.shipping') : 0;
            $total = $subtotal + $tax + $shipping;

            // Create Order
            $order = Order::create([
                'user_id' => $request->user_id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => $request->status,
                'payment_status' => $request->payment_status,
                'payment_method' => $request->payment_method,
                'shipping_address' => $request->shipping_address,
                'billing_address' => $request->shipping_address, // assume same for simplicity
                'notes' => $request->notes,
            ]);

            // Create OrderItems and decrement stock
            foreach ($itemsData as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'product_name' => $itemData['product_name'],
                    'price' => $itemData['price'],
                    'quantity' => $itemData['quantity'],
                    'total' => $itemData['total'],
                ]);

                // Decrement stock if simple product
                $product = $itemData['product_ref'];
                if ($product->type != 'service' && $request->status !== 'cancelled') {
                    $product->decrement('stock', $itemData['quantity']);
                }
            }

            DB::commit();

            return redirect()->route('admin.orders.index')
                ->with('success', 'Order created successfully. Number: ' . $order->order_number);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $order->load(['user', 'items.product']);
        return view('admin.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        return redirect()->route('admin.orders.show', $order);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->payment_method === 'pawapay' && (
                $validated['payment_status'] !== $order->payment_status ||
                ($validated['status'] === 'cancelled' && $order->pawapay_deposit_id && !in_array($order->pawapay_status, ['FAILED', 'REJECTED'], true))
            )) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment_status' => 'Verify pawaPay payments before changing this order. Resolve pending payments or refunds before cancellation.',
                ]);
            }
            if ($order->payment_method === 'mtn_momo' && (
                $validated['payment_status'] !== $order->payment_status ||
                ($validated['status'] === 'cancelled' && $order->momo_reference && $order->momo_status !== 'FAILED')
            )) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment_status' => 'MoMo payment must be verified with MTN. Resolve pending payments or refunds before cancellation.',
                ]);
            }
            $wasCancelled = $order->status === 'cancelled';
            $isCancelled = $validated['status'] === 'cancelled';
            if ($wasCancelled !== $isCancelled) {
                foreach ($order->items as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if (!$product || $product->type === 'service') {
                        continue;
                    }
                    if (!$isCancelled && $product->stock < $item->quantity) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'status' => 'Insufficient stock for product: ' . $product->name,
                        ]);
                    }
                    $product->increment('stock', $isCancelled ? $item->quantity : -$item->quantity);
                }
            }
            $order->update($validated);
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Order status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        if ($order->momo_reference || $order->pawapay_deposit_id) {
            return back()->with('error', 'Orders with payment transactions must be retained for reconciliation.');
        }
        DB::beginTransaction();
        try {
            // Restore stock if the order wasn't already cancelled
            if ($order->status !== 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product && $item->product->type !== 'service') {
                        $item->product->increment('stock', $item->quantity);
                    }
                }
            }

            $order->delete();
            DB::commit();

            return redirect()->route('admin.orders.index')
                ->with('success', 'Order deleted successfully and stock restored.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.orders.index')
                ->with('error', 'Failed to delete order.');
        }
    }
}
