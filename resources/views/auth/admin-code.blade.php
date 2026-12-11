@extends('shop.layout')
@section('content')
<div class="auth-card"><h1>Verify admin sign-in</h1>
@if(app()->environment('local') && config('mail.default') === 'log' && session('local_admin_code'))
<p>Email delivery is disabled on this local installation. Your sign-in code is <strong>{{ session('local_admin_code') }}</strong>. It expires in five minutes.</p>
@else
<p>Enter the six-digit code sent to your admin email. It expires in five minutes.</p>
@endif
<form method="post" action="{{ route('admin-code') }}">@csrf
<label for="code">One-time code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
<button>Verify and sign in</button></form><p><a href="{{ route('login') }}">Sign in again for a new code</a></p></div>
@endsection
