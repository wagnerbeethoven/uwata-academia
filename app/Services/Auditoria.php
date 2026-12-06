<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Model;

final class Auditoria
{
    /** @param  array<string, scalar|null>  $dados  ids e estado mínimo */
    public static function registrar(?User $ator, string $acao, Model $alvo, array $dados = []): void
    {
        $academiaId = $alvo instanceof Academia ? $alvo->id : $alvo->getAttribute('academia_id');

        AuditoriaEvento::query()->create([
            'academia_id' => $academiaId ?? app(Tenant::class)->id(),
            'ator_id' => $ator?->id,
            'acao' => $acao,
            'alvo_tipo' => $alvo->getMorphClass(),
            'alvo_id' => $alvo->getKey(),
            'dados' => $dados === [] ? null : $dados,
        ]);
    }
}
