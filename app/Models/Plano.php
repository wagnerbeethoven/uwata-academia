<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CicloPlano;
use App\Enums\PlanoStatus;
use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\PlanoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $academia_id
 * @property CicloPlano $ciclo
 * @property PlanoStatus $status
 * @property int $preco_centavos
 */
#[Fillable(['academia_id', 'nome', 'descricao', 'preco_centavos', 'ciclo', 'status'])]
class Plano extends Model
{
    /** @use HasFactory<PlanoFactory> */
    use HasFactory, PertenceAAcademia, SoftDeletes;

    protected $table = 'planos';

    protected function casts(): array
    {
        return [
            'preco_centavos' => 'integer',
            'ciclo' => CicloPlano::class,
            'status' => PlanoStatus::class,
        ];
    }

    /** @return BelongsToMany<Servico, $this> */
    public function servicos(): BelongsToMany
    {
        return $this->belongsToMany(Servico::class, 'plano_servico')->orderBy('nome');
    }
}
