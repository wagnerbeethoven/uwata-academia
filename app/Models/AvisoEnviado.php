<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Registro de que um aviso já saiu para uma cobrança. Só se cria. */
#[Fillable(['academia_id', 'cobranca_id', 'tipo', 'enviado_em'])]
class AvisoEnviado extends Model
{
    public $timestamps = false;

    protected $table = 'avisos_enviados';

    protected function casts(): array
    {
        return ['enviado_em' => 'datetime'];
    }
}
