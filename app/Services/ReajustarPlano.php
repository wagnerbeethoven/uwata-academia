<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Reajuste de preço em massa por plano (#25, D14). Muda o preço guardado nas matrículas que
 * ainda ocupam vaga, para valer nas próximas cobranças. Cobrança já emitida e contrato já
 * gerado nunca mudam. A conta é em inteiros: percentual em centésimos de ponto, arredondado ao centavo.
 */
final class ReajustarPlano
{
    public const MINIMO = -5000;

    public const MAXIMO = 10000;

    /** "5", "5,5", "-3.25" viram centésimos de ponto percentual (550); texto inválido ou fora do limite vira null. */
    public static function percentualParaCentesimos(?string $texto): ?int
    {
        $texto = trim((string) $texto);
        if (! preg_match('/^(-)?(\d{1,3})(?:[.,](\d{1,2}))?%?$/', $texto, $m)) {
            return null;
        }
        $valor = ((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '0', 2, '0');
        $valor = $m[1] === '-' ? -$valor : $valor;

        return $valor >= self::MINIMO && $valor <= self::MAXIMO && $valor !== 0 ? $valor : null;
    }

    public static function reajustar(int $centavos, int $centesimos): int
    {
        return max(1, intdiv($centavos * (10000 + $centesimos) * 2 + 10000, 20000));
    }

    /** @return array{matriculas: int, atual: int, novo: int, diferenca: int} impacto mensal sobre as matrículas afetadas */
    public function previa(Plano $plano, int $centesimos): array
    {
        $atual = 0;
        $novo = 0;
        $quantas = 0;
        $this->afetadas($plano)->each(function (Matricula $m) use ($centesimos, &$atual, &$novo, &$quantas): void {
            $quantas++;
            $atual += $m->preco_centavos;
            $novo += self::reajustar($m->preco_centavos, $centesimos);
        });

        return ['matriculas' => $quantas, 'atual' => $atual, 'novo' => $novo, 'diferenca' => $novo - $atual];
    }

    /** @return int quantas matrículas foram reajustadas */
    public function aplicar(User $ator, Plano $plano, int $centesimos, bool $atualizarPlano): int
    {
        return DB::transaction(function () use ($ator, $plano, $centesimos, $atualizarPlano): int {
            $quantas = 0;
            $this->afetadas($plano)->each(function (Matricula $m) use ($centesimos, &$quantas): void {
                $m->update(['preco_centavos' => self::reajustar($m->preco_centavos, $centesimos)]);
                $quantas++;
            });

            $precoAntes = $plano->preco_centavos;
            if ($atualizarPlano) {
                $plano->update(['preco_centavos' => self::reajustar($precoAntes, $centesimos)]);
            }

            Auditoria::registrar($ator, 'plano.reajustado', $plano, [
                'centesimos' => $centesimos,
                'matriculas' => $quantas,
                'plano_atualizado' => $atualizarPlano,
            ]);

            return $quantas;
        });
    }

    /** @return LazyCollection<int, Matricula> */
    private function afetadas(Plano $plano)
    {
        return Matricula::query()->where('plano_id', $plano->id)
            ->whereIn('status', [MatriculaStatus::Pendente, MatriculaStatus::Ativa, MatriculaStatus::Suspensa])
            ->lazyById();
    }
}
