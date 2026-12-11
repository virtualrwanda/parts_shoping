<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RecordVisitor
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $agent = $request->userAgent();
        if (!$request->isMethod('GET') || !$request->routeIs('shop.home', 'shop.product', 'equipment.index')
            || $response->getStatusCode() !== 200 || $request->user()?->isAdmin() || !$agent
            || preg_match('/bot|crawler|spider|headless|preview|curl|wget|monitor/i', $agent)) return $response;
        try {
            if (!Schema::hasTable('daily_visitors')) return $response;
            $visitor = $request->session()->get('_visitor_id');
            if (!$visitor) {
                $visitor = (string) Str::uuid();
                $request->session()->put('_visitor_id', $visitor);
            }
            $day = now(config('analytics.timezone'))->toDateString();
            $hash = hash_hmac('sha256', $day.'|'.$visitor, (string) config('app.key'));
            DB::table('daily_visitors')->insertOrIgnore(['day' => $day, 'visitor_hash' => $hash, 'page_views' => 0]);
            DB::table('daily_visitors')->where('day', $day)->where('visitor_hash', $hash)->increment('page_views');
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);
        }
        return $response;
    }
}
