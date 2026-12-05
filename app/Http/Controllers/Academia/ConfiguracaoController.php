<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarConfiguracoesRequest;
use App\Models\Academia;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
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
}
