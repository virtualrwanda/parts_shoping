<?php
namespace App\Http\Middleware;
use App\Services\ConfiguredEmail;
use Closure;
use Illuminate\Http\Request;
class ApplyEmailSettings
{
    public function handle(Request $request, Closure $next) { return ConfiguredEmail::run(fn () => $next($request)); }
}
