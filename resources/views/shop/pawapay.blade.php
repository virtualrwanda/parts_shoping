@if($order->payment_method === 'pawapay' && $order->payment_status === 'unpaid' && $order->status !== 'cancelled')
<section class="panel" style="margin-top:25px"><h2>Pay with pawaPay</h2>
@if(!\App\Services\Pawapay::available())<p>Mobile money payments are temporarily unavailable. Contact the shop about payment.</p>
@elseif(!$order->pawapay_deposit_id)
<p>Pay <strong>{{ \App\Support\Money::format($order->total) }}</strong> with MTN Mobile Money through pawaPay. Approve the payment on your phone. Never enter your PIN here.</p>
@if(config('pawapay.base_url') === 'https://api.sandbox.pawapay.io')<div class="notice">Test mode: no real money will be collected.</div>@endif
<form action="{{ route('pawapay.pay', $order) }}" method="POST">@csrf<label for="pawapay-phone">MTN Rwanda phone number</label><input id="pawapay-phone" type="tel" name="phone" placeholder="0781234567" value="{{ old('phone') }}" required autocomplete="tel"><button>Pay with pawaPay</button></form>
@else
<p>Payment status: <strong>{{ $order->pawapay_status }}</strong></p><p>Approve the request on your phone, then check the status. If it failed or no prompt appeared, contact the shop with order {{ $order->order_number }} before paying again.</p>
<form action="{{ route('pawapay.check', $order) }}" method="POST">@csrf<button>Check payment status</button></form>
@endif
</section>
@endif
