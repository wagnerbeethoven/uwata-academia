<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarFilialRequest;
use App\Models\Academia;
use App\Models\Filial;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FilialController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('viewAny', Filial::class);

        return view('academia.filiais.index', ['academia' => $academia, 'filiais' => Filial::query()->orderBy('nome')->get()]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Filial::class);

        return view('academia.filiais.form', ['academia' => $academia, 'filial' => null]);
    }

    public function store(SalvarFilialRequest $request, Academia $academia): RedirectResponse
    {
        $filial = Filial::query()->create($request->validated() + ['ativa' => true]);
        Auditoria::registrar($request->user(), 'filial.criada', $filial);

        return to_route('academia.filiais.index', $academia)->with('status', 'Filial cadastrada.');
    }

    public function edit(Academia $academia, Filial $filial): View
    {
        Gate::authorize('update', $filial);

        return view('academia.filiais.form', ['academia' => $academia, 'filial' => $filial]);
    }

    public function update(SalvarFilialRequest $request, Academia $academia, Filial $filial): RedirectResponse
    {
        $filial->update($request->validated());
        Auditoria::registrar($request->user(), 'filial.atualizada', $filial);

        return to_route('academia.filiais.index', $academia)->with('status', 'Filial atualizada.');
    }

    public function alternar(Request $request, Academia $academia, Filial $filial): RedirectResponse
    {
        Gate::authorize('update', $filial);
        $filial->update(['ativa' => ! $filial->ativa]);
        Auditoria::registrar($request->user(), $filial->ativa ? 'filial.reativada' : 'filial.desativada', $filial);

        return to_route('academia.filiais.index', $academia)->with('status', $filial->ativa ? 'Filial reativada.' : 'Filial desativada.');
    }
}
