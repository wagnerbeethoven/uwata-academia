<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CobrancaStatus;
use App\Models\Cobranca;
use Illuminate\Support\Carbon;

/** Leituras financeiras da academia a partir das cobranças: o que entrou, o que falta entrar e o que está atrasado. */
final class Financeiro
{
    /** Faixas da idade do atraso, em dias: [rótulo, de, até]. */
    private const FAIXAS_ATRASO = [['1 a 7 dias', 1, 7], ['8 a 30 dias', 8, 30], ['31 a 60 dias', 31, 60], ['Mais de 60 dias', 61, null]];

    private const MESES = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

    /** Janela, em dias, da taxa de inadimplência. */
    public const JANELA_INADIMPLENCIA = 90;

    /**
     * @return array{recebido_mes: int, recebido_mes_anterior: int, variacao: int|null, a_receber: int, em_atraso: int, inadimplencia: float|null, previsto_30: int}
     */
    public function resumo(): array
    {
        $hoje = now()->startOfDay();
        $recebido = $this->recebidoEm($hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth());
        $anterior = $this->recebidoEm($hoje->copy()->subMonthNoOverflow()->startOfMonth(), $hoje->copy()->subMonthNoOverflow()->endOfMonth());
        $pendentes = fn () => Cobranca::query()->where('status', CobrancaStatus::Pendente);
        $emAtraso = (int) $pendentes()->where('vencimento', '<', $hoje->toDateString())->sum('valor_centavos');
        $emitido = (int) Cobranca::query()->where('status', '!=', CobrancaStatus::Cancelada)
            ->whereBetween('vencimento', [$hoje->copy()->subDays(self::JANELA_INADIMPLENCIA)->toDateString(), $hoje->copy()->subDay()->toDateString()])->sum('valor_centavos');

        return [
            'recebido_mes' => $recebido,
            'recebido_mes_anterior' => $anterior,
            'variacao' => $anterior > 0 ? (int) round(($recebido - $anterior) / $anterior * 100) : null,
            'a_receber' => (int) $pendentes()->where('vencimento', '>=', $hoje->toDateString())->sum('valor_centavos'),
            'em_atraso' => $emAtraso,
            'inadimplencia' => $emitido > 0 ? round(min($emAtraso, $emitido) / $emitido * 100, 1) : null,
            'previsto_30' => (int) $pendentes()->whereBetween('vencimento', [$hoje->toDateString(), $hoje->copy()->addDays(30)->toDateString()])->sum('valor_centavos'),
        ];
    }

    /**
     * Por mês, do mais antigo ao atual: o que tinha de entrar (vencimentos, sem cancelados) e o que entrou (pagamentos).
     *
     * @return list<array{rotulo: string, esperado: int, recebido: int, atual: bool}>
     */
    public function fluxoMensal(int $meses = 6): array
    {
        $linhas = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $inicio = now()->startOfMonth()->subMonthsNoOverflow($i);
            $fim = $inicio->copy()->endOfMonth();
            $linhas[] = [
                'rotulo' => self::MESES[$inicio->month - 1].'/'.$inicio->format('y'),
                'esperado' => (int) Cobranca::query()->where('status', '!=', CobrancaStatus::Cancelada)->whereBetween('vencimento', [$inicio->toDateString(), $fim->toDateString()])->sum('valor_centavos'),
                'recebido' => $this->recebidoEm($inicio, $fim),
                'atual' => $i === 0,
            ];
        }

        return $linhas;
    }

    /**
     * Cobranças vencidas e não pagas, por tempo de atraso.
     *
     * @return list<array{faixa: string, quantidade: int, valor: int}>
     */
    public function idadeDoAtraso(): array
    {
        $hoje = now()->startOfDay();

        return array_map(function (array $faixa) use ($hoje): array {
            [$rotulo, $de, $ate] = $faixa;
            $consulta = Cobranca::query()->where('status', CobrancaStatus::Pendente)
                ->where('vencimento', '<=', $hoje->copy()->subDays($de)->toDateString())
                ->when($ate !== null, fn ($q) => $q->where('vencimento', '>=', $hoje->copy()->subDays($ate)->toDateString()));

            return ['faixa' => $rotulo, 'quantidade' => (clone $consulta)->count(), 'valor' => (int) $consulta->sum('valor_centavos')];
        }, self::FAIXAS_ATRASO);
    }

    /**
     * Recebido no mês corrente por forma de pagamento, do maior para o menor.
     *
     * @return list<array{forma: string, valor: int}>
     */
    public function recebidoPorForma(): array
    {
        $linhas = Cobranca::query()->where('status', CobrancaStatus::Paga)
            ->whereBetween('pago_em', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('forma_pagamento, SUM(valor_centavos) as total')->groupBy('forma_pagamento')->get();

        $porForma = [];
        foreach ($linhas as $linha) {
            $porForma[] = ['forma' => $linha->forma_pagamento?->rotulo() ?? 'Outro', 'valor' => (int) $linha->getAttribute('total')];
        }
        usort($porForma, fn (array $a, array $b) => $b['valor'] <=> $a['valor']);

        return $porForma;
    }

    private function recebidoEm(Carbon $de, Carbon $ate): int
    {
        return (int) Cobranca::query()->where('status', CobrancaStatus::Paga)->whereBetween('pago_em', [$de, $ate])->sum('valor_centavos');
    }
}
