@extends('admin.layouts.app')

@section('title', 'Activity Logs')

@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-4">
    <h1><span aria-hidden="true">â—·</span> Activity Logs</h1>
    <div>
        <form action="{{ route('admin.activity.clear-old') }}" method="POST" onsubmit="return confirm('Clear logs older than 6 months?')">
        @csrf
        <button type="submit" class="ui-button ui-small ui-danger">
            <span aria-hidden="true">Ã—</span> Clear Old
        </button>
        </form>
    </div>
</div>

@include('admin.layouts.report')
<div class="ui-panel">
    <div class="ui-panel-body">
        <div class="ui-table-scroll">
            <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Model</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th>Date/Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->id }}</td>
                        <td>
                            @if($log->user)
                                <strong>{{ $log->user->name }}</strong>
                            @else
                                <span class="text-slate-600">System</span>
                            @endif
                        </td>
                        <td>
                            <span class="ui-badge
                                @if($log->action == 'created') bg-success
                                @elseif($log->action == 'updated') bg-info
                                @elseif($log->action == 'deleted') bg-danger
                                @else bg-secondary @endif">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td>
                            <strong>{{ class_basename($log->model_type) }}</strong>
                            <small class="text-slate-600">#{{ $log->model_id }}</small>
                        </td>
                        <td>{{ Str::limit($log->description, 100) }}</td>
                        <td>
                            <small class="text-slate-600">{{ $log->ip_address ?: 'N/A' }}</small>
                        </td>
                        <td>
                            <small>{{ $log->created_at->format('M d, Y H:i') }}</small>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center">No activity logs found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
