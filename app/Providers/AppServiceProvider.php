<?php

namespace App\Providers;

use App\Tenancy\CurrentTenant;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu instance per request.
        $this->app->scoped(CurrentTenant::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Layout memakai Bootstrap 5, jadi pagination ikut markup Bootstrap 5.
        Paginator::useBootstrapFive();

        // Nama bulan/hari Carbon dalam Bahasa Indonesia ("Mei", "Minggu").
        Carbon::setLocale(config('app.locale', 'id'));
        setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'id', 'Indonesian_Indonesia.1252');
    }
}
