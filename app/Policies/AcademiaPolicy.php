<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Academia;
use App\Models\User;

class AcademiaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_super_admin;
    }

    public function view(User $user, Academia $academia): bool
    {
        return $user->is_super_admin || $user->academias()->whereKey($academia->id)->exists();
    }

    /** Painel, relatórios e retenção: dono, gestor e a equipe do Uwata. A recepção cai em Frequência. */
    public function gerir(User $user, Academia $academia): bool
    {
        return $user->is_super_admin || $user->academias()->whereKey($academia->id)->wherePivotIn('papel', ['dono', 'gestor'])->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_super_admin;
    }

    public function update(User $user, Academia $academia): bool
    {
        return $user->is_super_admin;
    }

    /** Dados da academia e equipe: o dono (ou a equipe do Uwata). Gestor só opera. */
    public function configurar(User $user, Academia $academia): bool
    {
        return $user->is_super_admin || $user->academias()->whereKey($academia->id)->wherePivot('papel', 'dono')->exists();
    }

    /** Suspender e reativar: só a equipe do Uwata (D7). */
    public function suspend(User $user, Academia $academia): bool
    {
        return $user->is_super_admin;
    }
}
