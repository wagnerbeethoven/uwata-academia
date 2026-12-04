<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Matricula;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class MatriculaPolicy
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

    public function update(User $user, Matricula $matricula): bool
    {
        return $this->administra($user, $matricula->academia_id);
    }
}
