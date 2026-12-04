<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Plano;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class PlanoPolicy
{
    use MembroDaAcademia;

    public function viewAny(User $user): bool
    {
        return $this->administra($user);
    }

    public function create(User $user): bool
    {
        return $this->administra($user);
    }

    public function update(User $user, Plano $plano): bool
    {
        return $this->administra($user, $plano->academia_id);
    }
}
