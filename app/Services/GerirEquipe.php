<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PapelNaAcademia;
use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\Academia;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Gestores da academia: pessoas com conta ativa no Uwata (D3). O dono não sai por aqui. */
final class GerirEquipe
{
    public function adicionarGestor(User $ator, Academia $academia, string $email): User
    {
        try {
            $usuario = app(UwataClient::class)->userByEmail($email);
        } catch (UwataUnavailable) {
            throw ValidationException::withMessages(['email_gestor' => 'Não foi possível consultar o Uwata agora. Tente de novo em instantes.']);
        }

        if ($usuario === null || ! $usuario->active) {
            throw ValidationException::withMessages(['email_gestor' => 'Esse e-mail não tem conta ativa no Uwata.']);
        }

        $user = User::query()->firstOrCreate(['uwata_user_id' => $usuario->id], ['name' => $usuario->name, 'email' => $usuario->email]);
        if ($academia->usuarios()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['email_gestor' => 'Essa pessoa já faz parte da equipe.']);
        }

        $academia->usuarios()->attach($user->id, ['papel' => PapelNaAcademia::Gestor->value]);
        Auditoria::registrar($ator, 'equipe.gestor_adicionado', $academia, ['user_id' => $user->id]);

        return $user;
    }

    public function removerGestor(User $ator, Academia $academia, User $gestor): void
    {
        $ehGestor = $academia->usuarios()->whereKey($gestor->id)->wherePivot('papel', PapelNaAcademia::Gestor->value)->exists();
        if (! $ehGestor) {
            throw ValidationException::withMessages(['gestor' => 'Só é possível remover um gestor da equipe.']);
        }

        $academia->usuarios()->detach($gestor->id);
        Auditoria::registrar($ator, 'equipe.gestor_removido', $academia, ['user_id' => $gestor->id]);
    }
}
