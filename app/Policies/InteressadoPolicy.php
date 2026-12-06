<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Interessado;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

/** O funil é atendimento de balcão: toda a equipe, inclusive a recepção, atende interessados. */
class InteressadoPolicy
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

    public function update(User $user, Interessado $interessado): bool
    {
        return $this->opera($user, $interessado->academia_id);
    }
}
