<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Services\GerirContrato;
use App\Support\ContratoPadrao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Modelo de contrato da academia. É texto jurídico: só o dono mexe, e cada salvamento cria uma versão nova. */
class ModeloDeContratoController extends Controller
{
    public function edit(Academia $academia, GerirContrato $gerir): View
    {
        Gate::authorize('configurar', $academia);
        $modelo = $gerir->modeloAtivo();

        return view('academia.configuracoes.contrato', [
            'academia' => $academia,
            'modelo' => $modelo,
            'titulo' => $modelo->titulo ?? ContratoPadrao::TITULO,
            'corpo' => $modelo->corpo ?? ContratoPadrao::corpo(),
            'variaveis' => ContratoPadrao::VARIAVEIS,
        ]);
    }

    public function update(Request $request, Academia $academia, GerirContrato $gerir): RedirectResponse
    {
        Gate::authorize('configurar', $academia);
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:160'],
            'corpo' => ['required', 'string', 'min:50', 'max:20000'],
        ]);

        $modelo = $gerir->salvarModelo($request->user(), $dados['titulo'], $dados['corpo']);

        return to_route('academia.contrato-modelo.edit', $academia)->with('status', 'Modelo salvo como versão '.$modelo->versao.'. Vale para as próximas matrículas.');
    }
}
