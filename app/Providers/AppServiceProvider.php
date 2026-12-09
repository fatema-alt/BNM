<?php

namespace App\Providers;

use App\Services\System\AutoSchemaMigrator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            app(AutoSchemaMigrator::class)->ensureUpToDate();
        }
    }
}
