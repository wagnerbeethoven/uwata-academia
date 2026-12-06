<?php

use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\ExigeSegundoFator;
use App\Http\Middleware\ResolverAcademia;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // O gateway não tem sessão nem token CSRF; a autenticação do aviso é a credencial do driver.
        $middleware->validateCsrfTokens(except: ['webhooks/*', 'catraca/*']);
        $middleware->alias(['super-admin' => EnsureSuperAdmin::class, 'academia' => ResolverAcademia::class, '2fa' => ExigeSegundoFator::class]);
        // A academia tem de estar fixada antes do binding de {filial}, {plano} e {matricula}.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolverAcademia::class);
        // Troca de senha derruba as sessões abertas em outros dispositivos.
        $middleware->authenticateSessions();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
