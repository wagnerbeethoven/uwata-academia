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

    public function create(User $user): bool
    {
        return $user->is_super_admin;
    }

    public function update(User $user, Academia $academia): bool
    {
        return $user->is_super_admin;
    }

    /** Suspender e reativar: só a equipe do Uwata (D7). */
    public function suspend(User $user, Academia $academia): bool
    {
        return $user->is_super_admin;
    }
}
