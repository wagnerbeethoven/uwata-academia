<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\PresencaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entrada de um aluno numa filial, registrada pela recepção.
 *
 * @property int $academia_id
 * @property int $filial_id
 * @property int $matricula_id
 * @property Carbon $entrada_em
 */
#[Fillable(['academia_id', 'filial_id', 'matricula_id', 'uwata_user_id', 'registrada_por', 'entrada_em'])]
class Presenca extends Model
{
    /** @use HasFactory<PresencaFactory> */
    use HasFactory, PertenceAAcademia;

    protected $table = 'presencas';

    protected function casts(): array
    {
        return ['entrada_em' => 'datetime', 'uwata_user_id' => 'integer'];
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }

    /** @return BelongsTo<Filial, $this> */
    public function filial(): BelongsTo
    {
        return $this->belongsTo(Filial::class);
    }
}
