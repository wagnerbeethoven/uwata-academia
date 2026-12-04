<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAAcademia;
use Database\Factories\FilialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $academia_id
 * @property bool $ativa
 */
#[Fillable(['academia_id', 'nome', 'endereco', 'ativa'])]
class Filial extends Model
{
    /** @use HasFactory<FilialFactory> */
    use HasFactory, PertenceAAcademia, SoftDeletes;

    protected $table = 'filiais';

    protected function casts(): array
    {
        return ['ativa' => 'boolean'];
    }
}
