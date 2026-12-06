<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Academia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Chave de acesso da catraca: uma por academia, guardada só como hash e mostrada uma única vez. */
final class Catraca
{
    private const PREFIXO = 'cat_';

    /** Gera uma chave nova (a anterior deixa de valer) e a devolve em texto puro, só agora. */
    public function gerar(Academia $academia, ?User $ator): string
    {
        $chave = self::PREFIXO.Str::random(40);
        $academia->forceFill(['catraca_token_hash' => $this->hash($chave), 'catraca_token_gerado_em' => Carbon::now()])->save();
        Auditoria::registrar($ator, 'catraca.chave_gerada', $academia);

        return $chave;
    }

    public function revogar(Academia $academia, ?User $ator): void
    {
        $academia->forceFill(['catraca_token_hash' => null, 'catraca_token_gerado_em' => null])->save();
        Auditoria::registrar($ator, 'catraca.chave_revogada', $academia);
    }

    public function academiaDaChave(?string $chave): ?Academia
    {
        if ($chave === null || ! str_starts_with($chave, self::PREFIXO)) {
            return null;
        }

        return Academia::query()->where('catraca_token_hash', $this->hash($chave))->first();
    }

    private function hash(string $chave): string
    {
        return hash('sha256', $chave);
    }
}
