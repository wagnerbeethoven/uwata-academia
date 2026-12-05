<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Models\Cobranca;
use App\Models\Matricula;
use App\Models\Presenca;
use Illuminate\Support\Carbon;

/** Leituras de retenção da academia: quem está sumindo, quanto entra por mês, quanto fica e quando o espaço enche. */
final class Retencao
{
    /** Aluno ativo sem entrada há tanto tempo (ou que nunca veio) entra na lista de risco. */
    public const DIAS_SEM_VIR = 14;

    /**
     * Matrículas ativas sem entrada recente, das que somem há mais tempo para as mais recentes.
     * Quem se matriculou há menos de DIAS_SEM_VIR dias ainda não conta: não deu tempo de vir.
     *
     * @return list<array{matricula: Matricula, dias: int, nunca_veio: bool}>
     */
    public function emRisco(int $limite = 50): array
    {
        $hoje = now()->startOfDay();
        $linhas = [];
        foreach (Matricula::query()->where('status', MatriculaStatus::Ativa)->withMax('presencas as ultima_entrada', 'entrada_em')->get() as $m) {
            $ultima = $m->getAttribute('ultima_entrada');
            $referencia = is_string($ultima) ? Carbon::parse($ultima)->startOfDay() : $m->inicio->copy()->startOfDay();
            $dias = (int) $referencia->diffInDays($hoje);
            if ($dias >= self::DIAS_SEM_VIR) {
                $linhas[] = ['matricula' => $m, 'dias' => $dias, 'nunca_veio' => ! is_string($ultima)];
            }
        }
        usort($linhas, fn (array $a, array $b) => $b['dias'] <=> $a['dias']);

        return array_slice($linhas, 0, $limite);
    }

    /**
     * Dias sem vir de cada aluno com matrícula ativa, pela entrada mais recente (ou pelo início, se nunca veio).
     * Aluno com mais de uma matrícula ativa fica com o menor valor.
     *
     * @return array<int, int>
     */
    public function diasSemVirPorAluno(): array
    {
        $hoje = now()->startOfDay();
        $mapa = [];
        foreach (Matricula::query()->where('status', MatriculaStatus::Ativa)->withMax('presencas as ultima_entrada', 'entrada_em')->get() as $m) {
            $ultima = $m->getAttribute('ultima_entrada');
            $referencia = is_string($ultima) ? Carbon::parse($ultima)->startOfDay() : $m->inicio->copy()->startOfDay();
            $dias = (int) $referencia->diffInDays($hoje);
            $mapa[$m->uwata_user_id] = isset($mapa[$m->uwata_user_id]) ? min($mapa[$m->uwata_user_id], $dias) : $dias;
        }

        return $mapa;
    }

    /**
     * Quantas matrículas das coortes com mais de um mês seguem ativas; null sem histórico para estimar.
     * Aproxima a renovação: quem sai antes do fim some da base, quem fica renova.
     */
    public function taxaDeRetencao(): ?float
    {
        $corte = now()->startOfMonth()->subMonth();
        $antigas = Matricula::query()->where('inicio', '>=', now()->startOfMonth()->subMonths(5)->toDateString())->where('inicio', '<', $corte->toDateString())->get(['status']);

        return $antigas->isEmpty() ? null : $antigas->where('status', MatriculaStatus::Ativa)->count() / $antigas->count();
    }

    /**
     * Dinheiro esperado em cada horizonte: cobranças já geradas e vencendo até lá, e uma estimativa
     * das renovações (preço das matrículas que acabam no período vezes a taxa de retenção observada).
     *
     * @return list<array{dias: int, pendentes: int, renovacoes: int|null}>
     */
    public function previsaoDeCaixa(): array
    {
        $hoje = now()->startOfDay();
        $taxa = $this->taxaDeRetencao();
        $linhas = [];
        foreach ([30, 60, 90] as $dias) {
            $limite = $hoje->copy()->addDays($dias);
            $pendentes = (int) Cobranca::query()->where('status', CobrancaStatus::Pendente)->where('vencimento', '<=', $limite->toDateString())->sum('valor_centavos');
            $acabando = (int) Matricula::query()->where('status', MatriculaStatus::Ativa)->where('fim', '>', $hoje->toDateString())->where('fim', '<=', $limite->toDateString())->sum('preco_centavos');
            $linhas[] = ['dias' => $dias, 'pendentes' => $pendentes, 'renovacoes' => $taxa === null ? null : (int) round($acabando * $taxa)];
        }

        return $linhas;
    }

    /** Receita mensal recorrente: preço de cada matrícula ativa dividido pelos meses do seu ciclo. */
    public function receitaRecorrente(): int
    {
        return (int) Matricula::query()->where('status', MatriculaStatus::Ativa)
            ->with(['plano' => fn ($q) => $q->withTrashed()])
            ->get()
            ->sum(function (Matricula $m): int {
                $meses = $m->plano?->ciclo->meses() ?? 1;

                return intdiv($m->preco_centavos, max(1, $meses));
            });
    }

    /**
     * Matrículas iniciadas em cada um dos últimos 6 meses e quantas continuam ativas.
     *
     * @return list<array{mes: string, iniciadas: int, ativas: int, percentual: int}>
     */
    public function coortes(): array
    {
        $inicio = now()->startOfMonth()->subMonths(5);
        $matriculas = Matricula::query()->where('inicio', '>=', $inicio->toDateString())->get(['inicio', 'status']);
        $linhas = [];
        for ($i = 0; $i < 6; $i++) {
            $mes = $inicio->copy()->addMonths($i);
            $doMes = $matriculas->filter(fn (Matricula $m) => $m->inicio->format('Y-m') === $mes->format('Y-m'));
            $ativas = $doMes->where('status', MatriculaStatus::Ativa)->count();
            $linhas[] = ['mes' => $mes->format('m/Y'), 'iniciadas' => $doMes->count(), 'ativas' => $ativas, 'percentual' => $doMes->isEmpty() ? 0 : (int) round($ativas * 100 / $doMes->count())];
        }

        return $linhas;
    }

    /**
     * Entradas dos últimos 30 dias por dia da semana e período do dia.
     *
     * @return array<string, array{manha: int, tarde: int, noite: int}>
     */
    public function picos(): array
    {
        $dias = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        $mapa = array_fill_keys($dias, ['manha' => 0, 'tarde' => 0, 'noite' => 0]);
        foreach (Presenca::query()->where('entrada_em', '>=', now()->subDays(30)->startOfDay())->pluck('entrada_em') as $entrada) {
            $periodo = $entrada->hour < 12 ? 'manha' : ($entrada->hour < 18 ? 'tarde' : 'noite');
            $mapa[$dias[$entrada->dayOfWeek]][$periodo]++;
        }

        return $mapa;
    }
}
