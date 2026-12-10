<?php

return [
    'currency' => 'RWF',
    'shipping' => (int) env('SHOP_SHIPPING_RWF', 0),
    // Configure only after a merchant account and verified payment integration exist.
    'payment_methods' => ['cash_on_delivery' => 'Cash on delivery'],
];
