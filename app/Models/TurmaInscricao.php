<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $academia_id
 * @property int $turma_id
 * @property int $matricula_id
 * @property string $situacao confirmada ou espera
 */
#[Fillable(['academia_id', 'turma_id', 'matricula_id', 'situacao'])]
class TurmaInscricao extends Model
{
    use PertenceAAcademia;

    public const CONFIRMADA = 'confirmada';

    public const ESPERA = 'espera';

    protected $table = 'turma_inscricoes';

    /** @return BelongsTo<Turma, $this> */
    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }
}
