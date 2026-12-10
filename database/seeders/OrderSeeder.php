<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrderSeeder extends Seeder
{
    public function run()
    {
        // Create some customers
        $customer1 = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $customer2 = User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        // Get some products to create order items
        $p1 = Product::where('sku', 'ENG-V8-BLOCK')->first();
        $p2 = Product::where('sku', 'BRK-CER-FNT')->first();
        $p3 = Product::where('sku', 'LGT-LED-H11')->first();
        $p4 = Product::where('sku', 'TOL-CRL-20V')->first();
        $p5 = Product::where('sku', 'SRV-WSH-PRM')->first();

        // Order 1: Delivered
        if ($p1 && $p2) {
            $subtotal = $p1->price + ($p2->price * 2);
            $tax = $subtotal * 0.1;
            $shipping = 50.00;
            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'user_id' => $customer1->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => 'delivered',
                'payment_status' => 'paid',
                'payment_method' => 'credit_card',
                'shipping_address' => "123 Main St\nSpringfield, IL 62701",
                'billing_address' => "123 Main St\nSpringfield, IL 62701",
                'notes' => 'Please deliver to the back door.',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p1->id,
                'product_name' => $p1->name,
                'price' => $p1->price,
                'quantity' => 1,
                'total' => $p1->price,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p2->id,
                'product_name' => $p2->name,
                'price' => $p2->price,
                'quantity' => 2,
                'total' => $p2->price * 2,
            ]);
        }

        // Order 2: Processing
        if ($p3 && $p4) {
            $subtotal = ($p3->sale_price ?? $p3->price) + ($p4->sale_price ?? $p4->price);
            $tax = $subtotal * 0.1;
            $shipping = 15.00;
            $total = $subtotal + $tax + $shipping;

            $order2 = Order::create([
                'user_id' => $customer2->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => 'processing',
                'payment_status' => 'paid',
                'payment_method' => 'paypal',
                'shipping_address' => "456 Oak Ave\nLincoln, NE 68508",
                'notes' => null,
            ]);

            OrderItem::create([
                'order_id' => $order2->id,
                'product_id' => $p3->id,
                'product_name' => $p3->name,
                'price' => $p3->sale_price ?? $p3->price,
                'quantity' => 1,
                'total' => $p3->sale_price ?? $p3->price,
            ]);

            OrderItem::create([
                'order_id' => $order2->id,
                'product_id' => $p4->id,
                'product_name' => $p4->name,
                'price' => $p4->sale_price ?? $p4->price,
                'quantity' => 1,
                'total' => $p4->sale_price ?? $p4->price,
            ]);
        }

        // Order 3: Pending
        if ($p5) {
            $subtotal = $p5->sale_price ?? $p5->price;
            $tax = $subtotal * 0.1;
            $shipping = 0.00;
            $total = $subtotal + $tax + $shipping;

            $order3 = Order::create([
                'user_id' => $customer1->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => 'cash_on_delivery',
                'shipping_address' => "123 Main St\nSpringfield, IL 62701",
                'notes' => 'Customer will pay upon service completion.',
            ]);

            OrderItem::create([
                'order_id' => $order3->id,
                'product_id' => $p5->id,
                'product_name' => $p5->name,
                'price' => $p5->sale_price ?? $p5->price,
                'quantity' => 1,
                'total' => $p5->sale_price ?? $p5->price,
            ]);
        }
    }
}
