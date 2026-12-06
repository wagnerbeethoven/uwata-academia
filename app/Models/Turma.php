<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiaDaSemana;
use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\TurmaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Horário com vagas limitadas (aula coletiva, turma de musculação). Quem passa da capacidade entra na lista de espera.
 *
 * @property int $academia_id
 * @property int $filial_id
 * @property string $nome
 * @property DiaDaSemana $dia_semana
 * @property string $inicio
 * @property string $fim
 * @property int $capacidade
 * @property bool $ativa
 */
#[Fillable(['academia_id', 'filial_id', 'nome', 'dia_semana', 'inicio', 'fim', 'capacidade', 'ativa'])]
class Turma extends Model
{
    /** @use HasFactory<TurmaFactory> */
    use HasFactory, PertenceAAcademia;

    protected $table = 'turmas';

    protected function casts(): array
    {
        return ['dia_semana' => DiaDaSemana::class, 'capacidade' => 'integer', 'ativa' => 'boolean'];
    }

    /** @return BelongsTo<Filial, $this> */
    public function filial(): BelongsTo
    {
        return $this->belongsTo(Filial::class);
    }

    /** @return HasMany<TurmaInscricao, $this> */
    public function inscricoes(): HasMany
    {
        return $this->hasMany(TurmaInscricao::class);
    }

    public function horario(): string
    {
        return $this->dia_semana->rotulo().', '.$this->inicio.' às '.$this->fim;
    }
}
