<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\FormaDeAceite;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Contrato;
use App\Models\Matricula;
use App\Services\GerirContrato;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContratoController extends Controller
{
    public function show(Academia $academia, Contrato $contrato): View
    {
        Gate::authorize('view', $contrato);

        return view('academia.contratos.show', ['academia' => $academia, 'contrato' => $contrato->load('matricula')]);
    }

    public function gerar(Request $request, Academia $academia, Matricula $matricula, GerirContrato $gerir): RedirectResponse
    {
        Gate::authorize('create', Contrato::class);
        Gate::authorize('view', $matricula);

        $contrato = $gerir->gerar($request->user(), $matricula);
        if ($contrato === null) {
            return to_route('academia.matriculas.show', [$academia, $matricula])->with('error', 'A academia ainda não tem um modelo de contrato. O dono cria em Configurações.');
        }

        return to_route('academia.contratos.show', [$academia, $contrato]);
    }

    public function enviar(Request $request, Academia $academia, Contrato $contrato, GerirContrato $gerir): RedirectResponse
    {
        Gate::authorize('enviar', $contrato);

        $gerir->enviarPorEmail($request->user(), $contrato);

        return to_route('academia.contratos.show', [$academia, $contrato])->with('status', 'Contrato enviado por e-mail ao aluno.');
    }

    public function assinar(Request $request, Academia $academia, Contrato $contrato, GerirContrato $gerir): RedirectResponse
    {
        Gate::authorize('aceitar', $contrato);
        $dados = $request->validate(['forma' => ['required', Rule::enum(FormaDeAceite::class)]]);

        $gerir->registrarAceite($request->user(), $contrato, FormaDeAceite::from($dados['forma']));

        return to_route('academia.contratos.show', [$academia, $contrato])->with('status', 'Assinatura registrada.');
    }
}
