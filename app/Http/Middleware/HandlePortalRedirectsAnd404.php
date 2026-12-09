<?php

namespace App\Http\Middleware;

use App\Models\NotFoundLog;
use App\Models\RedirectRule;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class HandlePortalRedirectsAnd404
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('admin*', 'livewire*', 'up')) {
            $path = '/' . ltrim($request->getPathInfo(), '/');
            if ($path !== '//' && Schema::hasTable('redirects')) {
                $rule = RedirectRule::where('from_path', $path)->where('is_active', true)->first();
                if ($rule) {
                    $rule->increment('hits');

                    return redirect($rule->to_url, $rule->status_code ?: 301);
                }
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404 && $request->isMethod('GET') && ! $request->is('admin*', 'livewire*', 'favicon.ico')) {
            if (Schema::hasTable('not_found_logs')) {
                $path = '/' . ltrim($request->getPathInfo(), '/');
                $log = NotFoundLog::firstOrNew(['path' => substr($path, 0, 255)]);
                $log->hits = ($log->exists ? $log->hits : 0) + 1;
                $log->referrer = substr((string) $request->headers->get('referer', ''), 0, 255) ?: null;
                $log->last_seen_at = now();
                $log->save();
            }
        }

        return $response;
    }
}
