<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cobranca;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class CobrancaPolicy
{
    use MembroDaAcademia;

    public function viewAny(User $user): bool
    {
        return $this->administra($user);
    }

    public function update(User $user, Cobranca $cobranca): bool
    {
        return $this->administra($user, $cobranca->academia_id);
    }
}
