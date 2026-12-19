<?php

namespace App\Providers;

use App\Services\AiNewsroom\Contracts\DnsResolverInterface;
use App\Services\AiNewsroom\PhpDnsResolver;
use App\Services\System\AutoSchemaMigrator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DnsResolverInterface::class, PhpDnsResolver::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiters();

        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            app(AutoSchemaMigrator::class)->ensureUpToDate();
        }
    }

    protected function configureRateLimiters(): void
    {
        RateLimiter::for('comments', function (Request $request) {
            $key = $request->user()?->id ? 'user:' . $request->user()->id : 'ip:' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $req, array $headers) {
                $message = 'Too many comment submissions. Please wait a minute and try again.';

                return $req->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : response($message, 429, $headers);
            });
        });

        RateLimiter::for('newsletter', function (Request $request) {
            $key = $request->user()?->id ? 'user:' . $request->user()->id : 'ip:' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $req, array $headers) {
                $message = 'Too many subscription attempts. Please wait a minute and try again.';

                return $req->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : response($message, 429, $headers);
            });
        });

        RateLimiter::for('polls', function (Request $request) {
            $key = $request->user()?->id ? 'user:' . $request->user()->id : 'ip:' . $request->ip();

            return Limit::perMinute(10)->by($key)->response(function (Request $req, array $headers) {
                $message = 'Too many vote requests. Please wait a minute and try again.';

                return $req->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : response($message, 429, $headers);
            });
        });
    }
}
