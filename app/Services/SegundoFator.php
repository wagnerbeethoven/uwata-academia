<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Facades\Cache;

/** Confere o código do autenticador (D22, D23). Cada código vale uma vez só: um código visto ou espiado não entra de novo. */
final class SegundoFator
{
    public static function conferir(User $usuario, string $codigo): bool
    {
        if ($usuario->two_factor_secret === null) {
            return false;
        }

        $passo = Totp::verificar((string) $usuario->two_factor_secret, $codigo);

        return $passo !== null && Cache::add('totp-usado:'.$usuario->id.':'.$passo, true, 120);
    }
}
