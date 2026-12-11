@extends('admin.layouts.app')
@section('title', isset($machine) ? 'Edit rental machine' : 'Add rental machine')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3"><h1>{{ isset($machine) ? 'Edit rental machine' : 'Add rental machine' }}</h1><a class="ui-button ui-secondary" href="{{ route('admin.machines.index') }}">Back to machines</a></div>
<section class="ui-panel"><div class="ui-panel-body"><form method="post" action="{{ isset($machine) ? route('admin.machines.update', $machine) : route('admin.machines.store') }}" enctype="multipart/form-data">@csrf @isset($machine) @method('PUT') @endisset
<div class="ui-grid"><div class="md:col-span-6"><label for="name">Machine name or model</label><input class="ui-input" id="name" name="name" value="{{ old('name', $machine->name ?? '') }}" maxlength="255" required></div>
<div class="md:col-span-6"><label for="machine">Equipment type</label><select class="ui-input" id="machine" name="machine" required>@foreach(config('equipment') as $value => $label)<option value="{{ $value }}" @selected(old('machine', $machine->machine ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
@foreach(['hourly_rate' => 'Hourly rate (RWF)', 'daily_rate' => 'Daily rate (RWF)'] as $field => $label)<div class="md:col-span-6"><label for="{{ $field }}">{{ $label }}</label><input class="ui-input" type="number" id="{{ $field }}" name="{{ $field }}" min="1" max="100000000" step="1" value="{{ old($field, $machine->$field ?? '') }}" required></div>@endforeach
<div class="md:col-span-6"><label for="image">Machine photo {{ isset($machine) ? '(optional replacement)' : '' }}</label><input class="ui-input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" @required(!isset($machine))><p class="mt-2 text-sm text-slate-600">JPG, PNG or WebP, up to 4 MB. {{ isset($machine) ? 'Leave blank to keep the current photo.' : 'A photo is required before publishing.' }}</p></div>
@isset($machine)<div class="md:col-span-6"><img src="{{ asset('storage/'.$machine->image) }}" alt="Current photo of {{ $machine->name }}" class="max-h-48 w-full rounded-xl border border-slate-300 object-contain"></div>@endisset
</div><p class="mt-4 text-sm text-slate-600">Changes appear on the landing page and booking catalog. Existing booking prices stay unchanged.</p><button class="ui-button ui-primary" type="submit">{{ isset($machine) ? 'Save changes' : 'Publish rental machine' }}</button>
</form></div></section>
@endsection
