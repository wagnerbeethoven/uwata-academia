<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cobranca;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class CobrancaPolicy
{
    use MembroDaAcademia;

    /** Consulta: a recepção vê a lista para informar o aluno, mas não baixa, emite nem cancela. */
    public function viewAny(User $user): bool
    {
        return $this->opera($user);
    }

    /** Caixa do dia e exportação mexem com o dinheiro da academia inteira. */
    public function caixa(User $user): bool
    {
        return $this->administra($user);
    }

    public function exportar(User $user): bool
    {
        return $this->administra($user);
    }

    public function update(User $user, Cobranca $cobranca): bool
    {
        return $this->administra($user, $cobranca->academia_id);
    }
}
