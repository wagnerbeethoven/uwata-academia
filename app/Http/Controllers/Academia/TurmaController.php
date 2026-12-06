<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarTurmaRequest;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Turma;
use App\Models\TurmaInscricao;
use App\Services\Auditoria;
use App\Services\GerirTurma;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TurmaController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('viewAny', Turma::class);

        $turmas = Turma::query()->with('filial')->orderBy('dia_semana')->orderBy('inicio')->get();
        $contagens = TurmaInscricao::query()->selectRaw('turma_id, situacao, count(*) as total')->groupBy('turma_id', 'situacao')->get();
        $ocupacao = [];
        foreach ($contagens as $c) {
            $ocupacao[$c->turma_id][$c->situacao] = (int) $c->getAttribute('total');
        }

        return view('academia.turmas.index', ['academia' => $academia, 'turmas' => $turmas, 'ocupacao' => $ocupacao]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Turma::class);

        return view('academia.turmas.form', ['academia' => $academia, 'turma' => null, 'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get()]);
    }

    public function store(SalvarTurmaRequest $request, Academia $academia): RedirectResponse
    {
        $turma = Turma::query()->create($request->validated() + ['ativa' => true]);
        Auditoria::registrar($request->user(), 'turma.criada', $turma);

        return to_route('academia.turmas.show', [$academia, $turma])->with('status', 'Turma criada.');
    }

    public function edit(Academia $academia, Turma $turma): View
    {
        Gate::authorize('update', $turma);

        return view('academia.turmas.form', ['academia' => $academia, 'turma' => $turma, 'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get()]);
    }

    /** Aumentar a capacidade confirma, na hora, quem estava na espera. */
    public function update(SalvarTurmaRequest $request, Academia $academia, Turma $turma, GerirTurma $gerir): RedirectResponse
    {
        $turma->update($request->validated());
        Auditoria::registrar($request->user(), 'turma.atualizada', $turma);
        $promovidas = $gerir->promover($request->user(), $turma);

        return to_route('academia.turmas.show', [$academia, $turma])->with('status', 'Turma atualizada.'.($promovidas !== [] ? ' '.count($promovidas).' da lista de espera foram confirmados.' : ''));
    }

    public function alternar(Request $request, Academia $academia, Turma $turma): RedirectResponse
    {
        Gate::authorize('update', $turma);
        $turma->update(['ativa' => ! $turma->ativa]);
        Auditoria::registrar($request->user(), $turma->ativa ? 'turma.reativada' : 'turma.desativada', $turma);

        return to_route('academia.turmas.index', $academia)->with('status', $turma->ativa ? 'Turma reativada.' : 'Turma desativada.');
    }

    public function show(Academia $academia, Turma $turma): View
    {
        Gate::authorize('view', $turma);

        $inscricoes = TurmaInscricao::query()->with('matricula')->where('turma_id', $turma->id)->orderBy('id')->get();
        $candidatas = Matricula::query()->where('status', MatriculaStatus::Ativa)
            ->whereNotIn('id', $inscricoes->pluck('matricula_id'))->orderBy('aluno_nome')->limit(300)->get(['id', 'aluno_nome', 'uwata_user_id']);

        return view('academia.turmas.show', [
            'academia' => $academia,
            'turma' => $turma->load('filial'),
            'confirmadas' => $inscricoes->where('situacao', TurmaInscricao::CONFIRMADA)->values(),
            'espera' => $inscricoes->where('situacao', TurmaInscricao::ESPERA)->values(),
            'candidatas' => $candidatas,
            'zap' => session('promovida_zap'),
        ]);
    }

    public function inscrever(Request $request, Academia $academia, Turma $turma, GerirTurma $gerir): RedirectResponse
    {
        Gate::authorize('inscrever', $turma);
        $dados = $request->validate(['matricula_id' => ['required', 'integer']]);
        $matricula = Matricula::query()->whereKey((int) $dados['matricula_id'])->firstOrFail();

        $inscricao = $gerir->inscrever($request->user(), $turma, $matricula);

        return to_route('academia.turmas.show', [$academia, $turma])->with('status', $inscricao->situacao === TurmaInscricao::CONFIRMADA
            ? 'Aluno inscrito na turma.'
            : 'Turma cheia: o aluno entrou na lista de espera.');
    }

    public function sair(Request $request, Academia $academia, Turma $turma, TurmaInscricao $inscricao, GerirTurma $gerir): RedirectResponse
    {
        Gate::authorize('inscrever', $turma);
        abort_unless($inscricao->turma_id === $turma->id, 404);

        $promovida = $gerir->sair($request->user(), $inscricao);
        $retorno = to_route('academia.turmas.show', [$academia, $turma])->with('status', $promovida !== null
            ? 'Aluno retirado. '.($promovida->matricula->aluno_nome ?? 'O próximo da espera').' foi confirmado na vaga.'
            : 'Aluno retirado da turma.');

        if ($promovida !== null) {
            $zap = Whatsapp::link($promovida->matricula->telefone, 'Oi! Aqui é da '.$academia->nome.'. Abriu uma vaga e você está confirmado na turma '.$turma->nome.' ('.$turma->horario().'). Te esperamos!');
            $retorno->with('promovida_zap', $zap);
        }

        return $retorno;
    }
}
