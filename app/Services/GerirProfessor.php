<?php

declare(strict_types=1);

namespace App\Services;

use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\Professor;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Vincula à academia um professor que já tem conta no Uwata. */
final class GerirProfessor
{
    public function adicionar(User $ator, string $email): Professor
    {
        try {
            $usuario = app(UwataClient::class)->userByEmail($email);
        } catch (UwataUnavailable) {
            throw ValidationException::withMessages(['email_professor' => 'Não foi possível consultar o Uwata agora. Tente de novo em instantes.']);
        }

        if ($usuario === null || ! $usuario->active || ! $usuario->isTrainer()) {
            throw ValidationException::withMessages(['email_professor' => 'Esse e-mail não é de um professor com conta ativa no Uwata.']);
        }

        // Inclui os removidos: quem saiu e volta reaproveita o registro em vez de bater na chave única.
        $professor = Professor::withTrashed()->where('uwata_user_id', $usuario->id)->first();
        if ($professor !== null && ! $professor->trashed() && $professor->ativo) {
            throw ValidationException::withMessages(['email_professor' => 'Esse professor já está na academia.']);
        }

        if ($professor === null) {
            $professor = Professor::query()->create(['uwata_user_id' => $usuario->id, 'nome' => $usuario->name, 'ativo' => true]);
        } else {
            $professor->restore();
            $professor->update(['nome' => $usuario->name, 'ativo' => true]);
        }
        Auditoria::registrar($ator, 'professor.adicionado', $professor, ['uwata_user_id' => $usuario->id]);

        return $professor;
    }
}
