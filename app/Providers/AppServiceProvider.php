<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;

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
        // Livewire serve o build CSP (sem eval). A URL distinta impede navegadores de reaproveitar o avaliador em cache.
        Livewire::setScriptRoute(function ($handle) {
            $file = config('app.debug') ? 'livewire.csp.js' : 'livewire.csp.min.js';

            return Route::get(EndpointResolver::prefix().'/'.$file, $handle);
        });
    }
}
