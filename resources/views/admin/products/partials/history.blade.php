<!-- Product Activity History -->
<div class="ui-panel mt-4">
    <div class="ui-panel-header">
        <h5><span aria-hidden="true">â—·</span> Product Activity History</h5>
    </div>
    <div class="ui-panel-body">
        @if($product->activityLogs->count() > 0)
        <div class="timeline">
            @foreach($product->activityLogs()->with('user')->latest()->limit(20)->get() as $log)
            <div class="timeline-item">
                <div class="timeline-marker
                    @if($log->action == 'created') bg-success
                    @elseif($log->action == 'updated') bg-info
                    @elseif($log->action == 'deleted') bg-danger
                    @else bg-secondary @endif">
                    <span aria-hidden="true">&bull;</span>
                </div>
                <div class="timeline-content">
                    <div class="flex flex-wrap gap-3 justify-between">
                        <strong>{{ $log->action }}</strong>
                        <small class="text-slate-600">{{ $log->created_at->format('M d, Y H:i:s') }}</small>
                    </div>
                    <div>{{ $log->description }}</div>
                    <small class="text-slate-600">
                        By: {{ $log->user ? $log->user->name : 'System' }}
                        @if($log->ip_address)
                            <span class="ml-2"><span aria-hidden="true">â—‡</span> {{ $log->ip_address }}</span>
                        @endif
                    </small>

                    @if($log->changes)
                    <div class="mt-2">
                        <details class="mt-2"><summary class="ui-button ui-small ui-secondary"><span aria-hidden="true">â—‡</span> View Changes
                        </summary><div class="mt-2">
                            <div class="ui-panel ui-panel-body">
                                <div class="ui-table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table class="ui-table ui-compact ui-bordered">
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
                                            <td><span class="text-rose-700">{{ is_array($change['old'] ?? null) ? json_encode($change['old']) : ($change['old'] ?? 'NULL') }}</span></td>
                                            <td><span class="text-emerald-700">{{ is_array($change['new'] ?? null) ? json_encode($change['new']) : ($change['new'] ?? 'NULL') }}</span></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table></div>
                            </div>
                        </div></details>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-slate-600">No activity recorded for this product yet.</p>
        @endif
    </div>
</div>
