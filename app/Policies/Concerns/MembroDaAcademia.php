<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Enums\PapelNaAcademia;
use App\Models\User;
use App\Support\Tenancy\Tenant;

/**
 * Dono e gestor administram a academia do pedido; a equipe do Uwata também (suporte). A recepção só opera o dia a dia
 * (frequência, matrículas, consulta de alunos e cobranças): `opera` aceita qualquer membro, `administra` não aceita a recepção.
 */
trait MembroDaAcademia
{
    private function administra(User $user, ?int $academiaDoRecurso = null): bool
    {
        return $this->membro($user, $academiaDoRecurso, [PapelNaAcademia::Dono->value, PapelNaAcademia::Gestor->value]);
    }

    private function opera(User $user, ?int $academiaDoRecurso = null): bool
    {
        return $this->membro($user, $academiaDoRecurso, null);
    }

    /** @param  list<string>|null  $papeis  null aceita qualquer papel */
    private function membro(User $user, ?int $academiaDoRecurso, ?array $papeis): bool
    {
        $academiaId = app(Tenant::class)->id();
        if ($academiaId === null) {
            return false;
        }
        if ($academiaDoRecurso !== null && $academiaDoRecurso !== $academiaId) {
            return false;
        }
        if ($user->is_super_admin) {
            return true;
        }

        $vinculos = $user->academias()->whereKey($academiaId);

        return ($papeis === null ? $vinculos : $vinculos->whereIn('academia_usuarios.papel', $papeis))->exists();
    }
}
