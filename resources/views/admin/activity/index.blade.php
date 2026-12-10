@extends('admin.layouts.app')

@section('title', 'Activity Logs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-history"></i> Activity Logs</h1>
    <div>
        <form action="{{ route('admin.activity.clear-old') }}" method="POST" onsubmit="return confirm('Clear logs older than 6 months?')">
        @csrf
        <button type="submit" class="btn btn-sm btn-danger">
            <i class="fas fa-trash"></i> Clear Old
        </button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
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
                                <span class="text-muted">System</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge 
                                @if($log->action == 'created') bg-success
                                @elseif($log->action == 'updated') bg-info
                                @elseif($log->action == 'deleted') bg-danger
                                @else bg-secondary @endif">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td>
                            <strong>{{ class_basename($log->model_type) }}</strong>
                            <small class="text-muted">#{{ $log->model_id }}</small>
                        </td>
                        <td>{{ Str::limit($log->description, 100) }}</td>
                        <td>
                            <small class="text-muted">{{ $log->ip_address ?: 'N/A' }}</small>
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
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
