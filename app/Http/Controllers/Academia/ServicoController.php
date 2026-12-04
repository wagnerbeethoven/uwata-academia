<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarServicoRequest;
use App\Models\Academia;
use App\Models\Servico;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServicoController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('viewAny', Servico::class);

        return view('academia.servicos.index', ['academia' => $academia, 'servicos' => Servico::query()->orderBy('nome')->get()]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Servico::class);

        return view('academia.servicos.form', ['academia' => $academia, 'servico' => null]);
    }

    public function store(SalvarServicoRequest $request, Academia $academia): RedirectResponse
    {
        $servico = Servico::query()->create($request->validated() + ['ativo' => true]);
        Auditoria::registrar($request->user(), 'servico.criado', $servico);

        return to_route('academia.servicos.index', $academia)->with('status', 'Serviço cadastrado.');
    }

    public function edit(Academia $academia, Servico $servico): View
    {
        Gate::authorize('update', $servico);

        return view('academia.servicos.form', ['academia' => $academia, 'servico' => $servico]);
    }

    public function update(SalvarServicoRequest $request, Academia $academia, Servico $servico): RedirectResponse
    {
        $servico->update($request->validated());
        Auditoria::registrar($request->user(), 'servico.atualizado', $servico);

        return to_route('academia.servicos.index', $academia)->with('status', 'Serviço atualizado.');
    }

    public function alternar(Request $request, Academia $academia, Servico $servico): RedirectResponse
    {
        Gate::authorize('update', $servico);
        $servico->update(['ativo' => ! $servico->ativo]);
        Auditoria::registrar($request->user(), $servico->ativo ? 'servico.reativado' : 'servico.desativado', $servico);

        return to_route('academia.servicos.index', $academia)->with('status', $servico->ativo ? 'Serviço reativado.' : 'Serviço desativado.');
    }
}
