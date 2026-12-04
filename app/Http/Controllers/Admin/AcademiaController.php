<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AcademiaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalvarAcademiaRequest;
use App\Models\Academia;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\CadastrarAcademia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AcademiaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Academia::class);

        return view('admin.academias.index', [
            'academias' => Academia::query()->orderBy('nome')->paginate(25),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Academia::class);

        return view('admin.academias.create');
    }

    public function store(SalvarAcademiaRequest $request, CadastrarAcademia $cadastrar): RedirectResponse
    {
        /** @var User $ator */
        $ator = $request->user();
        $academia = $cadastrar->executar($ator, $request->safe()->only(['nome', 'slug', 'documento', 'cor_primaria', 'email_dono']));

        return to_route('admin.academias.edit', $academia)->with('status', 'Academia cadastrada.');
    }

    public function edit(Academia $academia): View
    {
        Gate::authorize('update', $academia);

        return view('admin.academias.edit', ['academia' => $academia->load('usuarios')]);
    }

    public function update(SalvarAcademiaRequest $request, Academia $academia): RedirectResponse
    {
        $academia->update($request->safe()->only(['nome', 'slug', 'documento', 'cor_primaria']));
        Auditoria::registrar($request->user(), 'academia.atualizada', $academia);

        return to_route('admin.academias.edit', $academia)->with('status', 'Academia atualizada.');
    }

    public function suspender(Request $request, Academia $academia): RedirectResponse
    {
        Gate::authorize('suspend', $academia);
        $academia->update(['status' => AcademiaStatus::Suspensa]);
        Auditoria::registrar($request->user(), 'academia.suspensa', $academia);

        return to_route('admin.academias.edit', $academia)->with('status', 'Academia suspensa.');
    }

    public function reativar(Request $request, Academia $academia): RedirectResponse
    {
        Gate::authorize('suspend', $academia);
        $academia->update(['status' => AcademiaStatus::Ativa]);
        Auditoria::registrar($request->user(), 'academia.reativada', $academia);

        return to_route('admin.academias.edit', $academia)->with('status', 'Academia reativada.');
    }
}
