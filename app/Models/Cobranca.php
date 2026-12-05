<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\CobrancaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * O que um aluno deve por um ciclo da matrícula. Dinheiro em centavos inteiros.
 *
 * @property int $academia_id
 * @property int $matricula_id
 * @property int $valor_centavos
 * @property CobrancaStatus $status
 * @property FormaPagamento|null $forma_pagamento
 * @property Carbon $competencia
 * @property Carbon $vencimento
 * @property Carbon|null $pago_em
 */
#[Fillable(['academia_id', 'matricula_id', 'competencia', 'valor_centavos', 'vencimento', 'status', 'pago_em', 'forma_pagamento', 'gateway', 'gateway_id', 'registrada_por', 'taxa_centavos', 'link_pagamento'])]
class Cobranca extends Model
{
    /** @use HasFactory<CobrancaFactory> */
    use HasFactory, PertenceAAcademia;

    protected $table = 'cobrancas';

    protected function casts(): array
    {
        return [
            'competencia' => 'date',
            'vencimento' => 'date',
            'valor_centavos' => 'integer',
            'status' => CobrancaStatus::class,
            'forma_pagamento' => FormaPagamento::class,
            'pago_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }

    /** Pendente com vencimento antes de hoje. O dia do vencimento ainda não é atraso. */
    public function emAtraso(): bool
    {
        return $this->status === CobrancaStatus::Pendente && $this->vencimento->lt(now()->startOfDay());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeEmAtraso(Builder $query): Builder
    {
        return $query->where('status', CobrancaStatus::Pendente)->where('vencimento', '<', now()->toDateString());
    }
}
