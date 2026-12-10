<!-- Product Activity History -->
<div class="card mt-4">
    <div class="card-header">
        <h5><i class="fas fa-history"></i> Product Activity History</h5>
    </div>
    <div class="card-body">
        @if($product->activityLogs->count() > 0)
        <div class="timeline">
            @foreach($product->activityLogs()->with('user')->latest()->limit(20)->get() as $log)
            <div class="timeline-item">
                <div class="timeline-marker 
                    @if($log->action == 'created') bg-success
                    @elseif($log->action == 'updated') bg-info
                    @elseif($log->action == 'deleted') bg-danger
                    @else bg-secondary @endif">
                    <i class="fas 
                        @if($log->action == 'created') fa-plus
                        @elseif($log->action == 'updated') fa-edit
                        @elseif($log->action == 'deleted') fa-trash
                        @else fa-info @endif">
                    </i>
                </div>
                <div class="timeline-content">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $log->action }}</strong>
                        <small class="text-muted">{{ $log->created_at->format('M d, Y H:i:s') }}</small>
                    </div>
                    <div>{{ $log->description }}</div>
                    <small class="text-muted">
                        By: {{ $log->user ? $log->user->name : 'System' }}
                        @if($log->ip_address)
                            <span class="ms-2"><i class="fas fa-map-pin"></i> {{ $log->ip_address }}</span>
                        @endif
                    </small>
                    
                    @if($log->changes)
                    <div class="mt-2">
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" 
                                data-bs-target="#changes{{ $log->id }}">
                            <i class="fas fa-code"></i> View Changes
                        </button>
                        <div class="collapse mt-2" id="changes{{ $log->id }}">
                            <div class="card card-body">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Field</th>
                                            <th>Old Value</th>
                                            <th>New Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($log->changes as $field => $change)
                                        <tr>
                                            <td><strong>{{ $field }}</strong></td>
                                            <td><span class="text-danger">{{ is_array($change['old'] ?? null) ? json_encode($change['old']) : ($change['old'] ?? 'NULL') }}</span></td>
                                            <td><span class="text-success">{{ is_array($change['new'] ?? null) ? json_encode($change['new']) : ($change['new'] ?? 'NULL') }}</span></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-muted">No activity recorded for this product yet.</p>
        @endif
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}
.timeline-item {
    position: relative;
    margin-bottom: 20px;
}
.timeline-marker {
    position: absolute;
    left: -30px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 10px;
}
.timeline-marker.bg-success { background: #28a745; }
.timeline-marker.bg-info { background: #17a2b8; }
.timeline-marker.bg-danger { background: #dc3545; }
.timeline-marker.bg-secondary { background: #6c757d; }
.timeline-content {
    padding: 10px 15px;
    background: #f8f9fa;
    border-radius: 5px;
    border-left: 3px solid #dee2e6;
}
</style>
