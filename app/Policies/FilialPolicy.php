<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Filial;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class FilialPolicy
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

    public function update(User $user, Filial $filial): bool
    {
        return $this->administra($user, $filial->academia_id);
    }
}
