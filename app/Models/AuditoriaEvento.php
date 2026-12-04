<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Registro imutável: só se cria. Dados em `dados` são ids e estado mínimo, nunca corpo de requisição. */
class AuditoriaEvento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'auditoria_eventos';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['dados' => 'array'];
    }
}
