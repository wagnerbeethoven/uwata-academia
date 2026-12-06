<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Services\Financeiro;
use App\Services\GerirCobranca;
use App\Services\LimiteDeAlunos;
use App\Services\Retencao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function index(Academia $academia, Retencao $retencao, Financeiro $financeiro, LimiteDeAlunos $limite): View|RedirectResponse
    {
        Gate::authorize('view', $academia);

        if (Gate::denies('gerir', $academia)) {
            return redirect()->route('academia.presencas.index', $academia);
        }

        $hoje = now()->startOfDay();
        $atraso = Cobranca::query()->emAtraso();

        return view('academia.painel', [
            'academia' => $academia,
            'primeirosPassos' => $this->primeirosPassos($academia),
            'ativas' => Matricula::query()->where('status', MatriculaStatus::Ativa)->count(),
            'vencendo' => Matricula::query()->where('status', MatriculaStatus::Ativa)->whereBetween('fim', [$hoje->toDateString(), $hoje->copy()->addDays(GerirCobranca::RENOVACAO_DIAS_ANTES)->toDateString()])->count(),
            'cobrancasEmAtraso' => (clone $atraso)->count(),
            'valorEmAtraso' => (int) (clone $atraso)->sum('valor_centavos'),
            'recebidoNoMes' => (int) Cobranca::query()->where('status', CobrancaStatus::Paga)->whereBetween('pago_em', [now()->startOfMonth(), now()->endOfMonth()])->sum('valor_centavos'),
            'alunosAtivos' => $limite->alunosAtivos(),
            'limiteAlunos' => $limite->limite(),
            'resumo' => $financeiro->resumo(),
            'fluxo' => $financeiro->fluxoMensal(),
            'idadeDoAtraso' => $financeiro->idadeDoAtraso(),
            'emRisco' => count($retencao->emRisco()),
            'receitaRecorrente' => $retencao->receitaRecorrente(),
            'entradasHoje' => Presenca::query()->whereBetween('entrada_em', [$hoje, $hoje->copy()->endOfDay()])->count(),
            'proximosVencimentos' => Matricula::query()->where('status', MatriculaStatus::Ativa)->whereNotNull('fim')->where('fim', '>=', $hoje->toDateString())->orderBy('fim')->limit(5)->get(),
            'maisAtrasadas' => Cobranca::query()->emAtraso()->with('matricula')->orderBy('vencimento')->limit(5)->get(),
        ]);
    }

    /**
     * Roteiro de quem acabou de chegar: filial, plano e primeira matrícula, nessa ordem. Some quando os três estão feitos.
     *
     * @return list<array{rotulo: string, feito: bool, url: string}>
     */
    private function primeirosPassos(Academia $academia): array
    {
        $passos = [
            ['rotulo' => 'Cadastre a primeira filial', 'feito' => Filial::query()->exists(), 'url' => route('academia.filiais.create', $academia)],
            ['rotulo' => 'Crie um plano com preço e ciclo', 'feito' => Plano::query()->exists(), 'url' => route('academia.planos.create', $academia)],
            ['rotulo' => 'Faça a primeira matrícula', 'feito' => Matricula::query()->exists(), 'url' => route('academia.matriculas.create', $academia)],
        ];

        return array_filter($passos, fn (array $p): bool => ! $p['feito']) === [] ? [] : $passos;
    }
}
