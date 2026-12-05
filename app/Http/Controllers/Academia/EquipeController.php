<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\AdicionarGestorRequest;
use App\Models\Academia;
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
            'podeGerir' => Gate::allows('configurar', $academia),
        ]);
    }

    public function store(AdicionarGestorRequest $request, Academia $academia, GerirEquipe $equipe): RedirectResponse
    {
        $equipe->adicionarGestor($request->user(), $academia, (string) $request->validated('email_gestor'));

        return to_route('academia.equipe.index', $academia)->with('status', 'Gestor adicionado.');
    }

    public function destroy(Request $request, Academia $academia, int $usuario, GerirEquipe $equipe): RedirectResponse
    {
        Gate::authorize('configurar', $academia);
        $gestor = $academia->usuarios()->whereKey($usuario)->first();
        abort_if(! $gestor instanceof User, 404);
        $equipe->removerGestor($request->user(), $academia, $gestor);

        return to_route('academia.equipe.index', $academia)->with('status', 'Gestor removido.');
    }
}
