@extends('admin.layouts.app')
@section('title', 'Administrators')
@section('content')
<div><h1>Administrators</h1><p class="mt-2 text-slate-600">Register administrators and control access to your business workspace.</p></div>
<details class="ui-panel settings-panel" @if($errors->any()) open @endif><summary class="ui-panel-header"><h2 class="!mb-0">Register an administrator</h2></summary><div class="ui-panel-body">
<form method="post" action="{{ route('admin.administrators.store') }}">@csrf
<div class="ui-grid">
<div class="md:col-span-6"><label for="admin-name">Full name</label><input class="ui-input" id="admin-name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="off" required></div>
<div class="md:col-span-6"><label for="admin-email">Email address</label><input class="ui-input" id="admin-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required></div>
<div class="md:col-span-6"><label for="admin-password">Password</label><input class="ui-input" id="admin-password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" aria-describedby="password-help" required></div>
<div class="md:col-span-6"><label for="admin-password-confirmation">Confirm password</label><input class="ui-input" id="admin-password-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" required></div>
</div><p id="password-help" class="mt-3 text-sm text-slate-600">Use at least 12 characters with uppercase, lowercase, a number, and a symbol. The email must not already belong to another account.</p>
<button class="ui-button ui-primary" type="submit">Register admin</button>
</form></div></details>
@include('admin.layouts.report')
<section class="ui-panel"><div class="ui-panel-header"><h2 class="!mb-1">Administrator access</h2><p class="!mb-0 text-sm text-slate-600">Revoking access preserves the account and its orders. Super admin accounts are protected.</p></div><div class="ui-panel-body">
<div class="ui-table-scroll" role="region" aria-label="Administrator accounts" tabindex="0"><table class="ui-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Registered</th><th>Actions</th></tr></thead><tbody>
@forelse($administrators as $administrator)
<tr><td>{{ $administrator->name }}</td><td>{{ $administrator->email }}</td><td><span class="ui-badge bg-info">{{ $administrator->isSuperAdmin() ? 'Super admin' : 'Admin' }}</span></td><td>{{ $administrator->created_at->format('d M Y') }}</td><td>
@if($administrator->isSuperAdmin())<span class="ui-badge">Protected account</span>@else
<form class="inline-block" method="post" action="{{ route('admin.administrators.revoke', $administrator) }}" onsubmit="return confirm('Revoke admin access for this account? They will retain customer access only.')">@csrf @method('PATCH')<button class="ui-button ui-danger" type="submit" aria-label="Revoke admin access for {{ $administrator->email }}">Revoke access</button></form>
@endif
</td></tr>
@empty<tr><td colspan="5">No administrators match these filters.</td></tr>@endforelse
</tbody></table></div>{{ $administrators->links() }}
</div></section>
@endsection
