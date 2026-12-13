<?php

namespace App\Providers;

use App\Events\DiplomePretRetrait;
use App\Listeners\SendDiplomePretRetraitEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Yajra\DataTables\Facades\DataTables;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! class_exists('DataTables')) {
            class_alias(DataTables::class, 'DataTables');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(DiplomePretRetrait::class, SendDiplomePretRetraitEmail::class);
    }
}
