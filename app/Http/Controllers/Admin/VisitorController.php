<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['days' => ['nullable', Rule::in([7, 30, 90])], 'export' => ['nullable', Rule::in(['csv'])]]);
        $days = (int) ($data['days'] ?? 30);
        $today = now(config('analytics.timezone'))->startOfDay();
        $counts = DB::table('daily_visitors')->selectRaw('day, COUNT(*) as visitors, SUM(page_views) as views')
            ->whereBetween('day', [$today->copy()->subDays($days - 1)->toDateString(), $today->toDateString()])
            ->groupBy('day')->get()->keyBy('day');
        $daily = collect(range(0, $days - 1))->map(function ($offset) use ($today, $counts) {
            $day = $today->copy()->subDays($offset)->toDateString();
            return ['day' => $day, 'visitors' => (int) ($counts[$day]->visitors ?? 0), 'views' => (int) ($counts[$day]->views ?? 0)];
        });
        if (($data['export'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($daily) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Date ('.config('analytics.timezone').')', 'Unique daily sessions', 'Page views'], ',', '"', '');
                foreach ($daily as $row) fputcsv($file, array_values($row), ',', '"', '');
                fclose($file);
            }, 'daily-visitors.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        return view('admin.visitors.index', compact('daily', 'days'));
    }
}
