<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um aviso de gateway já visto: a chave única (gateway, evento_id) é o que torna o webhook idempotente. */
class EventoPagamentoRecebido extends Model
{
    protected $table = 'eventos_pagamento';

    protected $guarded = [];
}
