@isset($report)
<section class="report-console ui-panel" aria-label="Report controls">
<div class="ui-panel-header flex flex-wrap items-center justify-between gap-3"><div><h2 class="!mb-1 !text-base">Data workspace</h2><p class="!mb-0 text-sm text-slate-600">Search all records, refine the report, then export your results.</p></div><span class="ui-badge bg-info">{{ number_format($report['matched']) }} matching records</span></div>
<div class="ui-panel-body">
<form method="get" action="{{ url()->current() }}" class="report-filters">
<label class="report-search">Search records<input class="ui-input" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or reference…" maxlength="150"></label>
@if($report['filter'])<label>{{ $report['filter']['label'] }}<select class="ui-input" name="filter"><option value="">All</option>@foreach($report['filter']['options'] as $value => $label)<option value="{{ $value }}" @selected((string) request('filter', '') === (string) $value)>{{ $label }}</option>@endforeach</select></label>@endif
<details class="report-advanced" @if(request()->filled('from') || request()->filled('to') || request()->filled('sort')) open @endif><summary class="ui-button ui-secondary">Dates &amp; sorting</summary><div class="report-advanced-fields"><label>Created from<input class="ui-input" type="date" name="from" value="{{ request('from') }}"></label>
<label>Created through<input class="ui-input" type="date" name="to" value="{{ request('to') }}" @if(request('from')) min="{{ request('from') }}" @endif></label>
<label>Sort by<select class="ui-input" name="sort">@foreach($report['sorts'] as $value => $label)<option value="{{ $value }}" @selected(request('sort', 'created_at') === $value)>{{ $label }}</option>@endforeach</select></label>
<label>Direction<select class="ui-input" name="direction"><option value="desc" @selected(request('direction', 'desc') === 'desc')>Descending</option><option value="asc" @selected(request('direction') === 'asc')>Ascending</option></select></label>
</div><p class="mt-3 text-sm text-slate-600">Dates filter when records were created. CSV includes all matching records; print uses the current page and visible columns.</p></details><label>Rows per page<select class="ui-input" name="per_page">@foreach([10, 25, 50, 100] as $size)<option @selected((int) request('per_page', 10) === $size)>{{ $size }}</option>@endforeach</select></label>
<div class="report-actions"><button class="ui-button ui-primary" type="submit">Apply filters</button><a class="ui-button ui-secondary" href="{{ url()->current() }}">Reset</a><button class="ui-button ui-outline" name="export" value="csv" type="submit">Download CSV</button><button class="ui-button ui-secondary" type="button" data-print-report>Print report</button></div>
</form>

</div>
<div class="report-metrics"><div><span>All records</span><strong>{{ number_format($report['total']) }}</strong></div><div><span>Matching filters</span><strong>{{ number_format($report['matched']) }}</strong></div>@foreach($report['metrics'] as $label => $value)<div><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach</div>
<div class="print-report-context">{{ request('q') ? 'Search: '.request('q').' · ' : '' }}Created: {{ request('from') ?: 'Any date' }} to {{ request('to') ?: 'Any date' }} · {{ $report['matched'] }} matching records · Printed {{ now()->format('d M Y H:i') }}</div>
</section>
@endisset
