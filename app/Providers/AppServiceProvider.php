<?php

namespace App\Providers;

use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataOAuth;
use App\Support\Tenancy\Tenant;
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
        // Uma academia por pedido; "scoped" zera entre pedidos e jobs.
        $this->app->scoped(Tenant::class);
        // Lança UwataUnavailable só quando alguém usa o cliente sem configuração.
        $this->app->bind(UwataClient::class, fn () => UwataClient::fromConfig());
        $this->app->bind(UwataOAuth::class, fn () => UwataOAuth::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // O nome do produto aparece sempre em minúsculo (D5), mesmo que o APP_NAME do servidor venha com maiúsculas.
        config(['app.name' => mb_strtolower((string) config('app.name'))]);

        // Livewire serve o build CSP (sem eval). A URL distinta impede navegadores de reaproveitar o avaliador em cache.
        Livewire::setScriptRoute(function ($handle) {
            $file = config('app.debug') ? 'livewire.csp.js' : 'livewire.csp.min.js';

            return Route::get(EndpointResolver::prefix().'/'.$file, $handle);
        });
    }
}
