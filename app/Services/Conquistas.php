<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Metas e conquistas de frequência, calculadas das entradas registradas (nada é gravado). A meta é de
 * {@see self::META_SEMANAL} entradas por semana, de segunda a domingo. A semana em andamento não quebra a sequência:
 * enquanto ela não fecha, vale a sequência até a semana passada.
 */
final class Conquistas
{
    public const META_SEMANAL = 2;

    /** Marcos de entradas no total. */
    public const MARCOS_ENTRADAS = [10, 25, 50, 100, 200, 365];

    /** Marcos de semanas seguidas cumprindo a meta. */
    public const MARCOS_SEMANAS = [4, 8, 12, 26, 52];

    /**
     * @param  Collection<int, Carbon>  $entradas
     * @return array{total: int, semana_atual: int, meta: int, sequencia: int, melhor_sequencia: int, marcos_entradas: list<int>, proximo_marco_entradas: int|null, marcos_semanas: list<int>, proximo_marco_semanas: int|null}
     */
    public function de(Collection $entradas, ?Carbon $hoje = null): array
    {
        $hoje = ($hoje ?? now())->copy()->startOfDay();
        $semanaAtual = $hoje->copy()->startOfWeek();

        // Entradas por semana, chaveadas pela segunda-feira (Y-m-d).
        $porSemana = $entradas->countBy(fn (Carbon $e) => $e->copy()->startOfWeek()->toDateString());
        $cumpriu = fn (Carbon $segunda): bool => ($porSemana[$segunda->toDateString()] ?? 0) >= self::META_SEMANAL;

        // Sequência atual: para trás a partir da semana passada, mais a atual se ela já bateu a meta.
        $sequencia = 0;
        $cursor = $semanaAtual->copy();
        if ($cumpriu($cursor)) {
            $sequencia++;
        }
        $cursor->subWeek();
        while ($cumpriu($cursor)) {
            $sequencia++;
            $cursor->subWeek();
        }

        $melhor = $this->melhorSequencia($porSemana);
        $total = $entradas->count();
        $marcosEntradas = array_values(array_filter(self::MARCOS_ENTRADAS, fn (int $m) => $total >= $m));
        $marcosSemanas = array_values(array_filter(self::MARCOS_SEMANAS, fn (int $m) => max($melhor, $sequencia) >= $m));

        return [
            'total' => $total,
            'semana_atual' => (int) ($porSemana[$semanaAtual->toDateString()] ?? 0),
            'meta' => self::META_SEMANAL,
            'sequencia' => $sequencia,
            'melhor_sequencia' => max($melhor, $sequencia),
            'marcos_entradas' => $marcosEntradas,
            'proximo_marco_entradas' => collect(self::MARCOS_ENTRADAS)->first(fn (int $m) => $total < $m),
            'marcos_semanas' => $marcosSemanas,
            'proximo_marco_semanas' => collect(self::MARCOS_SEMANAS)->first(fn (int $m) => max($melhor, $sequencia) < $m),
        ];
    }

    /** @param  Collection<string, int>  $porSemana */
    private function melhorSequencia(Collection $porSemana): int
    {
        $semanas = $porSemana->filter(fn (int $n) => $n >= self::META_SEMANAL)->keys()->sort()->values();
        $melhor = 0;
        $atual = 0;
        $anterior = null;

        foreach ($semanas as $segunda) {
            $atual = $anterior !== null && Carbon::parse($anterior)->addWeek()->toDateString() === $segunda ? $atual + 1 : 1;
            $melhor = max($melhor, $atual);
            $anterior = $segunda;
        }

        return $melhor;
    }
}
