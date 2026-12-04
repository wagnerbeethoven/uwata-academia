<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Servico;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class ServicoPolicy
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

    public function update(User $user, Servico $servico): bool
    {
        return $this->administra($user, $servico->academia_id);
    }
}
