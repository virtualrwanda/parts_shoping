@extends('shop.layout')
@section('title', 'Log in | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<div class="auth-card"><span class="eyebrow">Welcome back</span><h1>Your next project awaits.</h1><form action="{{ route('login') }}" method="POST">@csrf<label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required maxlength="255"><label class="check"><input type="checkbox" name="remember" value="1"> Remember me on this device</label><button>Log in</button></form><p>New here? <a href="{{ route('register') }}"><strong>Create an account</strong></a></p></div>
@endsection
