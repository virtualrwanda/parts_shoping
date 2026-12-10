@if($order->payment_method === 'mtn_momo' && $order->payment_status === 'unpaid' && $order->status !== 'cancelled')
<section class="panel" style="margin-top:25px"><h2>Pay with MTN MoMo</h2>
@if(!\App\Services\Momo::available())<p>MTN MoMo is temporarily unavailable. Contact the shop about payment.</p>
@elseif(!$order->momo_reference)
<p>Request a payment of <strong>{{ \App\Support\Money::format($order->total) }}</strong> on your MTN Rwanda number. Approve it on your phone. Never enter your MoMo PIN here.</p>
<form action="{{ route('momo.pay', $order) }}" method="POST">@csrf<label for="phone">MTN MoMo phone number</label><input id="phone" type="tel" name="phone" placeholder="0781234567" value="{{ old('phone') }}" required autocomplete="tel"><button>Request payment</button></form>
@else
<p>Payment request: <strong>{{ $order->momo_status }}</strong></p><p>Approve on your phone, then check the status. If the request failed or no prompt appeared, contact the shop with order {{ $order->order_number }} before making another payment.</p>
<form action="{{ route('momo.check', $order) }}" method="POST">@csrf<button>Check payment status</button></form>
@endif
</section>
@endif
