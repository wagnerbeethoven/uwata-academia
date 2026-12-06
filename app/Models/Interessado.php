<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InteressadoStatus;
use App\Enums\OrigemDoInteressado;
use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\InteressadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $academia_id
 * @property string $nome
 * @property string|null $telefone
 * @property string|null $email
 * @property OrigemDoInteressado $origem
 * @property InteressadoStatus $status
 * @property Carbon|null $aula_em
 * @property string|null $observacao
 * @property string|null $motivo_perda
 * @property int|null $indicado_por_matricula_id
 * @property Carbon|null $beneficio_em
 */
#[Fillable(['academia_id', 'filial_id', 'nome', 'telefone', 'email', 'origem', 'status', 'aula_em', 'observacao', 'motivo_perda', 'matricula_id', 'indicado_por_matricula_id', 'beneficio_em'])]
class Interessado extends Model
{
    /** @use HasFactory<InteressadoFactory> */
    use HasFactory, PertenceAAcademia;

    protected $table = 'interessados';

    protected function casts(): array
    {
        return [
            'origem' => OrigemDoInteressado::class,
            'status' => InteressadoStatus::class,
            'aula_em' => 'datetime',
            'beneficio_em' => 'datetime',
            'telefone' => 'encrypted',
            'email' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Matricula, $this> */
    public function indicador(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'indicado_por_matricula_id');
    }

    /** @return BelongsTo<Filial, $this> */
    public function filial(): BelongsTo
    {
        return $this->belongsTo(Filial::class);
    }
}
