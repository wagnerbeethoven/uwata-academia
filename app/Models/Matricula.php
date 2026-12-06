<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatriculaStatus;
use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\MatriculaFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property MatriculaStatus $status
 * @property int $academia_id
 * @property int $plano_id
 * @property int $filial_id
 * @property int $uwata_user_id
 * @property string|null $vaga_key
 * @property Carbon|null $suspensa_em
 * @property Carbon $inicio
 * @property Carbon|null $fim
 */
#[Fillable(['academia_id', 'filial_id', 'plano_id', 'uwata_user_id', 'aluno_nome', 'telefone', 'email', 'status', 'inicio', 'fim', 'suspensa_em', 'preco_centavos', 'cpf_cnpj', 'gateway_cliente_id', 'id_externo'])]
class Matricula extends Model
{
    /** @use HasFactory<MatriculaFactory> */
    use HasFactory, PertenceAAcademia;

    protected $table = 'matriculas';

    protected function casts(): array
    {
        return [
            'status' => MatriculaStatus::class,
            'inicio' => 'date',
            'fim' => 'date',
            'suspensa_em' => 'datetime',
            'preco_centavos' => 'integer',
            'uwata_user_id' => 'integer',
            'cpf_cnpj' => 'encrypted',
            'telefone' => 'encrypted',
            'email' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        // A vaga única por aluno e plano é regra do banco: a chave só existe enquanto a matrícula ocupa vaga.
        static::saving(function (self $matricula): void {
            // Defesa em profundidade: plano e filial têm de ser da mesma academia da matrícula.
            foreach ([Plano::class => $matricula->plano_id, Filial::class => $matricula->filial_id] as $model => $id) {
                if ($model::withoutGlobalScopes()->whereKey($id)->value('academia_id') !== $matricula->academia_id) {
                    throw new DomainException('Plano e filial precisam ser da mesma academia da matrícula.');
                }
            }

            $matricula->vaga_key = $matricula->status->ocupaVaga()
                ? "plano:{$matricula->plano_id}:aluno:{$matricula->uwata_user_id}"
                : null;
        });
    }

    /** @return BelongsTo<Plano, $this> */
    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class);
    }

    /** @return HasMany<Cobranca, $this> */
    public function cobrancas(): HasMany
    {
        return $this->hasMany(Cobranca::class);
    }

    /** Tem mensalidade pendente com vencimento passado. */
    public function emAtraso(): bool
    {
        return $this->cobrancas()->emAtraso()->exists();
    }

    /** @return HasOne<Contrato, $this> */
    public function contrato(): HasOne
    {
        return $this->hasOne(Contrato::class);
    }

    /** @return HasMany<Presenca, $this> */
    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

    /** @return BelongsTo<Filial, $this> */
    public function filial(): BelongsTo
    {
        return $this->belongsTo(Filial::class);
    }
}
