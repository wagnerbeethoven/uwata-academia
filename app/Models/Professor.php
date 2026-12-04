<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\ProfessorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Professor que atua na academia. A identidade é do Uwata; aqui só o vínculo com o tenant.
 *
 * @property int $academia_id
 * @property int $uwata_user_id
 * @property bool $ativo
 * @property string $nome
 */
#[Fillable(['academia_id', 'uwata_user_id', 'nome', 'ativo'])]
class Professor extends Model
{
    /** @use HasFactory<ProfessorFactory> */
    use HasFactory, PertenceAAcademia, SoftDeletes;

    protected $table = 'professores';

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'uwata_user_id' => 'integer'];
    }
}
