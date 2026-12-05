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
        return $this->opera($user);
    }

    public function create(User $user): bool
    {
        return $this->opera($user);
    }

    public function view(User $user, Presenca $presenca): bool
    {
        return $this->opera($user, $presenca->academia_id);
    }
}
