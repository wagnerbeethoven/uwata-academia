<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $academia_id
 * @property int $versao
 * @property string $titulo
 * @property string $corpo
 * @property bool $ativo
 */
#[Fillable(['academia_id', 'versao', 'titulo', 'corpo', 'ativo', 'criado_por'])]
class ModeloDeContrato extends Model
{
    use PertenceAAcademia;

    protected $table = 'modelos_contrato';

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'versao' => 'integer'];
    }
}
