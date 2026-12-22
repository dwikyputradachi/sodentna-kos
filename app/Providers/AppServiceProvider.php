<?php

namespace App\Providers;

use App\Models\RentalApplication;
use App\Models\TransferProof;
use App\Support\Whatsapp\OwnerDigest;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            require base_path('routes/transfers.php');
        }

        foreach ([TransferProof::class, RentalApplication::class] as $source) {
            $source::created(fn ($row) => OwnerDigest::queue($row));
        }

        if ($this->app->runningInConsole()) {
            Schedule::command('sodentna:owner-alerts')->everyFiveMinutes()->withoutOverlapping(10);
        }
    }
}
