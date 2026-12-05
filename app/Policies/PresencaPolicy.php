<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Presenca;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class PresencaPolicy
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

    public function view(User $user, Presenca $presenca): bool
    {
        return $this->administra($user, $presenca->academia_id);
    }
}
