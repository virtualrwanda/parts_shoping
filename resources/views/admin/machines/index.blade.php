@extends('admin.layouts.app')
@section('title', 'Rental machines')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3"><div><h1>Rental machines</h1><p class="mt-2 text-slate-600">Manage the equipment published on your landing page and booking catalog.</p></div><a class="ui-button ui-primary" href="{{ route('admin.machines.create') }}">Add rental machine</a></div>
@include('admin.layouts.report')
<section class="ui-panel"><div class="ui-panel-body"><div class="ui-table-scroll" role="region" aria-label="Rental machines" tabindex="0"><table class="ui-table"><thead><tr><th>Image</th><th>Machine</th><th>Equipment type</th><th>Hourly rate</th><th>Daily rate</th><th>Actions</th></tr></thead><tbody>
@forelse($machines as $machine)<tr><td><img src="{{ asset('storage/'.$machine->image) }}" alt="{{ $machine->name }}" class="h-16 w-24 rounded-lg object-contain" loading="lazy"></td><td>{{ $machine->name }}</td><td>{{ config('equipment.'.$machine->machine) }}</td><td>{{ number_format($machine->hourly_rate) }} RWF/hour</td><td>{{ number_format($machine->daily_rate) }} RWF/day</td><td><a class="ui-button ui-secondary" href="{{ route('admin.machines.show', $machine) }}">View</a> <a class="ui-button ui-outline" href="{{ route('admin.machines.edit', $machine) }}">Edit</a> <form class="inline-block" method="post" action="{{ route('admin.machines.destroy', $machine) }}" onsubmit="return confirm('Remove this machine from rental listings? Existing bookings will be preserved.')">@csrf @method('DELETE')<button class="ui-button ui-danger" type="submit">Delete</button></form></td></tr>
@empty<tr><td colspan="6">No rental machines match your filters. Add a machine to publish it on the landing page.</td></tr>@endforelse
</tbody></table></div>{{ $machines->links() }}</div></section>
<a class="ui-button ui-secondary" href="{{ route('admin.equipment.index') }}">Manage booking requests</a>
@endsection
