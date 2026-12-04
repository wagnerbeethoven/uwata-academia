<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use App\Support\Tenancy\Tenant;

/** Dono e gestor administram a academia do pedido; a equipe do Uwata também (suporte). Nenhum outro papel. */
trait MembroDaAcademia
{
    private function administra(User $user, ?int $academiaDoRecurso = null): bool
    {
        $academiaId = app(Tenant::class)->id();
        if ($academiaId === null) {
            return false;
        }
        if ($academiaDoRecurso !== null && $academiaDoRecurso !== $academiaId) {
            return false;
        }

        return $user->is_super_admin || $user->academias()->whereKey($academiaId)->exists();
    }
}
