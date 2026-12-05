<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PapelNaAcademia;
use App\Mail\ConviteDeEquipe;
use App\Models\Academia;
use App\Models\Convite;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Equipe da academia (D23): gestor e recepção entram por convite de e-mail, com senha própria. O dono é convidado na
 * criação da academia e não sai por aqui.
 */
final class GerirEquipe
{
    public const VALIDADE_DIAS = 7;

    /** Convida por e-mail. Um convite novo para o mesmo e-mail substitui o pendente, o que serve de reenvio. */
    public function convidar(?User $ator, Academia $academia, string $email, PapelNaAcademia $papel): Convite
    {
        $email = mb_strtolower(trim($email));

        $jaMembro = $academia->usuarios()->whereRaw('lower(users.email) = ?', [$email])->exists();
        if ($jaMembro) {
            throw ValidationException::withMessages(['email_convite' => 'Essa pessoa já faz parte da equipe.']);
        }

        Convite::query()->where('academia_id', $academia->id)->where('email', $email)->whereNull('aceito_em')->delete();

        $token = Str::random(48);
        $convite = Convite::query()->create([
            'academia_id' => $academia->id,
            'email' => $email,
            'papel' => $papel,
            'token_hash' => Convite::hashDe($token),
            'convidado_por' => $ator?->id,
            'expira_em' => now()->addDays(self::VALIDADE_DIAS),
        ]);

        Mail::to($email)->send(new ConviteDeEquipe($convite->setRelation('academia', $academia), $token));
        Auditoria::registrar($ator, 'equipe.convite_enviado', $academia, ['convite_id' => $convite->id, 'papel' => $papel->value]);

        return $convite;
    }

    public function cancelarConvite(User $ator, Academia $academia, Convite $convite): void
    {
        if ($convite->academia_id !== $academia->id || $convite->aceito_em !== null) {
            throw ValidationException::withMessages(['convite' => 'Esse convite não está mais pendente.']);
        }

        $convite->delete();
        Auditoria::registrar($ator, 'equipe.convite_cancelado', $academia, ['convite_id' => $convite->id]);
    }

    /** Gestor e recepção saem por aqui; o dono não. */
    public function removerMembro(User $ator, Academia $academia, User $membro): void
    {
        $removivel = $academia->usuarios()->whereKey($membro->id)->wherePivotIn('papel', [PapelNaAcademia::Gestor->value, PapelNaAcademia::Recepcao->value])->exists();
        if (! $removivel) {
            throw ValidationException::withMessages(['membro' => 'Só é possível remover gestor ou recepção da equipe.']);
        }

        $academia->usuarios()->detach($membro->id);
        Auditoria::registrar($ator, 'equipe.membro_removido', $academia, ['user_id' => $membro->id]);
    }
}
