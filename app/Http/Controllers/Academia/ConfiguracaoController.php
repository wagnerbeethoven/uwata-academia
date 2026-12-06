<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarConfiguracoesRequest;
use App\Models\Academia;
use App\Services\Auditoria;
use App\Services\Catraca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConfiguracaoController extends Controller
{
    public function edit(Academia $academia): View
    {
        Gate::authorize('configurar', $academia);

        return view('academia.configuracoes.edit', ['academia' => $academia]);
    }

    public function update(SalvarConfiguracoesRequest $request, Academia $academia): RedirectResponse
    {
        $academia->update($request->validated());
        Auditoria::registrar($request->user(), 'academia.configurada', $academia);

        return to_route('academia.configuracoes.edit', $academia)->with('status', 'Dados salvos.');
    }

    /** Gera a chave da catraca e a mostra uma única vez; gerar de novo invalida a anterior. */
    public function gerarCatraca(Request $request, Academia $academia, Catraca $catraca): RedirectResponse
    {
        Gate::authorize('configurar', $academia);

        return to_route('academia.configuracoes.edit', $academia)->with('catraca_chave', $catraca->gerar($academia, $request->user()));
    }

    public function revogarCatraca(Request $request, Academia $academia, Catraca $catraca): RedirectResponse
    {
        Gate::authorize('configurar', $academia);
        $catraca->revogar($academia, $request->user());

        return to_route('academia.configuracoes.edit', $academia)->with('status', 'Chave da catraca revogada. A catraca deixa de liberar entradas.');
    }
}
