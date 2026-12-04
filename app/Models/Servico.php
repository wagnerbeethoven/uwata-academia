<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\ServicoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $academia_id
 * @property bool $ativo
 * @property string $nome
 */
#[Fillable(['academia_id', 'nome', 'ativo'])]
class Servico extends Model
{
    /** @use HasFactory<ServicoFactory> */
    use HasFactory, PertenceAAcademia, SoftDeletes;

    protected $table = 'servicos';

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }
}
