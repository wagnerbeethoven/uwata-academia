<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Models\AuditoriaEvento;
use App\Models\Matricula;
use Illuminate\Support\Carbon;

/** Indicadores da base de alunos: receita recorrente, ticket médio, entradas e saídas do mês e cancelamento. */
final class Indicadores
{
    /**
     * Receita recorrente mensal (MRR) é o preço combinado de cada matrícula ativa dividido pelos meses do ciclo do plano.
     * Ticket médio é essa receita dividida pelas matrículas ativas. Cancelamento do mês é cancelamentos no mês sobre as
     * matrículas ativas no começo dele; sem base no começo do mês, fica sem valor em vez de inventar 0%.
     *
     * @return array{ativas: int, mrr: int, ticket_medio: int, novas_mes: int, cancelamentos_mes: int, cancelamento_pct: float|null, receita_anual: int}
     */
    public function da(?Carbon $referencia = null): array
    {
        $agora = $referencia ?? now();
        $inicioMes = $agora->copy()->startOfMonth();

        $ativas = Matricula::query()->where('status', MatriculaStatus::Ativa)->with('plano:id,ciclo')->get(['id', 'plano_id', 'preco_centavos']);
        $mrr = (int) round($ativas->sum(fn (Matricula $m) => $m->preco_centavos / max(1, $m->plano?->ciclo->meses() ?? 1)));

        $novas = Matricula::query()->where('created_at', '>=', $inicioMes)->count();
        $cancelamentos = AuditoriaEvento::query()
            ->where('acao', 'matricula.'.MatriculaStatus::Cancelada->value)
            ->where('created_at', '>=', $inicioMes)->count();
        $baseNoInicio = max(0, $ativas->count() + $cancelamentos - $novas);

        return [
            'ativas' => $ativas->count(),
            'mrr' => $mrr,
            'ticket_medio' => $ativas->count() > 0 ? (int) round($mrr / $ativas->count()) : 0,
            'novas_mes' => $novas,
            'cancelamentos_mes' => $cancelamentos,
            'cancelamento_pct' => $baseNoInicio > 0 ? round($cancelamentos / $baseNoInicio * 100, 1) : null,
            'receita_anual' => $mrr * 12,
        ];
    }
}
