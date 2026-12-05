<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\PapelNaAcademia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\AdicionarGestorRequest;
use App\Models\Academia;
use App\Models\Convite;
use App\Models\User;
use App\Services\GerirEquipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EquipeController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('view', $academia);

        return view('academia.equipe.index', [
            'academia' => $academia,
            'membros' => $academia->usuarios()->orderBy('name')->get(),
            'convites' => Convite::query()->pendentes()->where('academia_id', $academia->id)->orderBy('email')->get(),
            'podeGerir' => Gate::allows('configurar', $academia),
        ]);
    }

    public function store(AdicionarGestorRequest $request, Academia $academia, GerirEquipe $equipe): RedirectResponse
    {
        $equipe->convidar($request->user(), $academia, (string) $request->validated('email_convite'), PapelNaAcademia::from((string) $request->validated('papel')));

        return to_route('academia.equipe.index', $academia)->with('status', 'Convite enviado por e-mail.');
    }

    public function destroy(Request $request, Academia $academia, int $usuario, GerirEquipe $equipe): RedirectResponse
    {
        Gate::authorize('configurar', $academia);
        $gestor = $academia->usuarios()->whereKey($usuario)->first();
        abort_if(! $gestor instanceof User, 404);
        $equipe->removerMembro($request->user(), $academia, $gestor);

        return to_route('academia.equipe.index', $academia)->with('status', 'Pessoa removida da equipe.');
    }

    public function cancelarConvite(Request $request, Academia $academia, int $convite, GerirEquipe $equipe): RedirectResponse
    {
        Gate::authorize('configurar', $academia);
        $pendente = Convite::query()->where('academia_id', $academia->id)->whereKey($convite)->first();
        abort_if(! $pendente instanceof Convite, 404);
        $equipe->cancelarConvite($request->user(), $academia, $pendente);

        return to_route('academia.equipe.index', $academia)->with('status', 'Convite cancelado.');
    }
}
