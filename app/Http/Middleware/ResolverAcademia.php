<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Academia;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fixa a academia do pedido antes de qualquer binding de rota (a prioridade está em bootstrap/app.php),
 * para que `{filial}`, `{plano}` e `{matricula}` já sejam escopados. Quem não é membro recebe 404: a URL
 * de outra academia nem confirma que existe. Academia suspensa bloqueia os membros; a equipe do Uwata passa.
 */
class ResolverAcademia
{
    public function __construct(private readonly Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $slug = $request->route('academia');
        abort_unless($user instanceof User && is_string($slug), 404);

        $academia = Academia::query()->where('slug', $slug)->first();
        abort_if($academia === null, 404);
        abort_unless($user->is_super_admin || $user->academias()->whereKey($academia->id)->exists(), 404);
        abort_if(! $academia->estaAtiva() && ! $user->is_super_admin, 403, 'Esta academia está suspensa. Fale com a equipe do Uwata.');

        $this->tenant->definir($academia->id);
        $request->route()?->setParameter('academia', $academia);

        return $next($request);
    }
}
