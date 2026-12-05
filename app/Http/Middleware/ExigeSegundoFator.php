<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Dono, gestor e equipe do Uwata só usam o sistema com o autenticador ativo (D23). Sem ele, caem na tela de ativação. */
class ExigeSegundoFator
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User && $usuario->precisaDeSegundoFator()) {
            return redirect()->route('conta.seguranca')->with('error', 'Antes de continuar, ative o autenticador. É uma proteção obrigatória para quem cuida do dinheiro e da equipe.');
        }

        return $next($request);
    }
}
