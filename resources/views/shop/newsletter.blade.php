@extends('shop.layout')
@section('title', 'Newsletter preferences | PSS AUTO AND CONSTRUCTION GROUP LTD')
@section('content')
<section class="auth-card"><h1>{{ $action === 'confirm' ? 'Confirm your newsletter' : 'Unsubscribe from newsletters' }}</h1><p>{{ $action === 'confirm' ? 'Receive email updates when new products are published.' : 'Stop receiving new-product and promotional newsletters. Your customer account is unchanged.' }}</p><form method="post" action="{{ $actionUrl }}">@csrf<button type="submit">{{ $action === 'confirm' ? 'Confirm subscription' : 'Unsubscribe' }}</button></form></section>
@endsection
