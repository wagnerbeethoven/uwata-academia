<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Professor;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class ProfessorPolicy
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

    public function view(User $user, Professor $professor): bool
    {
        return $this->administra($user, $professor->academia_id);
    }

    public function update(User $user, Professor $professor): bool
    {
        return $this->administra($user, $professor->academia_id);
    }
}
