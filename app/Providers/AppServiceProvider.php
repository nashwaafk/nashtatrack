<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nama bulan/hari dalam Bahasa Indonesia (tgl(), translatedFormat)
        Carbon::setLocale(config('app.locale'));

        Paginator::useTailwind();
    }
}
