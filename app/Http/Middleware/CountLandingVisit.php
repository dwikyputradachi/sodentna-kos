<?php

namespace App\Http\Middleware;

use App\Support\SiteProperty;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class CountLandingVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200 || ! $request->hasSession() || $request->user()) {
            return $response;
        }
        // Anonymous sessions only. Filter obvious automated traffic and speculative browser requests.
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match('/bot|crawler|spider|slurp|preview|headless|curl|wget|facebookexternalhit|whatsapp|monitor|uptime/i', $agent)
            || str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch')) {
            return $response;
        }
        try {
            $property = SiteProperty::find();
            if (! $property) return $response;
            $today = now()->timezone('Asia/Jakarta')->toDateString();
            $key = 'landing_visit_'.$property->id;
            if ($request->session()->get($key) !== $today) {
                DB::transaction(function () use ($property, $today) {
                    $where = ['property_id' => $property->id, 'visited_on' => $today];
                    DB::table('landing_visit_daily')->insertOrIgnore($where + ['visits' => 0]);
                    DB::table('landing_visit_daily')->where($where)->increment('visits');
                });
                $request->session()->put($key, $today);
            }
        } catch (Throwable) {
            // Never expose errors or prevent the public page from loading if analytics fail.
        }

        return $response;
    }
}
