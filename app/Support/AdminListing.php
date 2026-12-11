<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminListing
{
    public static function render(Request $request, Builder $query, string $view, string $variable, array $search, array $sorts, array $columns, array $filter = [], array $sums = [])
    {
        $values = $request->validate([
            'q' => 'nullable|string|max:150',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('from') ? 'after_or_equal:from' : null]),
            'sort' => ['nullable', Rule::in(array_keys($sorts))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
            'filter' => ['nullable', Rule::in(array_keys($filter['options'] ?? []))],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $total = (clone $query)->count();
        $term = trim($values['q'] ?? '');
        if ($term !== '') {
            $query->where(function ($query) use ($term, $search) {
                foreach ($search as $field) {
                    if (str_contains($field, '.')) {
                        [$relation, $column] = explode('.', $field, 2);
                        $query->orWhereHas($relation, fn ($related) => $related->where($column, 'like', '%'.$term.'%'));
                    } else {
                        $query->orWhere($field, 'like', '%'.$term.'%');
                    }
                }
            });
        }
        if (!empty($values['from'])) $query->whereDate('created_at', '>=', $values['from']);
        if (!empty($values['to'])) $query->whereDate('created_at', '<=', $values['to']);
        if (isset($values['filter']) && $values['filter'] !== '') {
            $query->where($filter['field'], $values['filter']);
        }
        $matched = (clone $query)->count();
        $metrics = [];
        foreach ($sums as $label => $field) $metrics[$label] = (clone $query)->sum($field);
        $query->reorder($values['sort'] ?? 'created_at', $values['direction'] ?? 'desc')->orderBy('id', 'desc');
        if (($values['export'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($query, $columns) {
                $stream = fopen('php://output', 'w');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, array_keys($columns), ',', '"', '');
                foreach ($query->lazy(500) as $record) {
                    $row = [];
                    foreach ($columns as $getValue) {
                        $value = (string) $getValue($record);
                        $row[] = preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'".$value : $value;
                    }
                    fputcsv($stream, $row, ',', '"', '');
                }
                fclose($stream);
            }, $variable.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $records = $query->paginate((int) ($values['per_page'] ?? 10))->withQueryString();
        return view($view, [$variable => $records, 'report' => compact('total', 'matched', 'metrics', 'sorts', 'filter')]);
    }
}
