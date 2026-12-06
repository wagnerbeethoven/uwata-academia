<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Convite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Aceite do convite (D23): cria a conta local com a senha escolhida e liga a pessoa à academia com o papel convidado.
 * Com `$comUwata` (D25) não há senha: a conta nasce sem ela e a pessoa entra pelo Uwata, ligada pelo e-mail verificado. */
final class AceitarConvite
{
    public static function achar(string $token): ?Convite
    {
        return Convite::query()->pendentes()->where('token_hash', Convite::hashDe($token))->with('academia')->first();
    }

    /** Quem já tem senha só ganha o vínculo: a senha existente não muda por um link de e-mail. */
    public static function contaExistente(Convite $convite): ?User
    {
        $usuario = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($convite->email)])->first();

        return $usuario !== null && $usuario->password !== null ? $usuario : null;
    }

    /** @return array{0: User, 1: bool} usuário e se a senha foi definida agora (só então a sessão pode abrir direto) */
    public function executar(Convite $convite, ?string $nome, ?string $senha, bool $comUwata = false): array
    {
        return DB::transaction(function () use ($convite, $nome, $senha, $comUwata): array {
            $convite = Convite::query()->whereKey($convite->id)->lockForUpdate()->first();
            if ($convite === null || ! $convite->estaPendente()) {
                throw ValidationException::withMessages(['convite' => 'Esse convite não vale mais. Peça outro ao dono da academia.']);
            }

            $usuario = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($convite->email)])->first();
            $senhaDefinida = false;

            if ($usuario === null && $comUwata) {
                $usuario = new User(['email' => $convite->email]);
                $usuario->forceFill(['name' => filled($nome) ? $nome : Str::before($convite->email, '@'), 'email_verified_at' => now()])->save();
            } elseif ($comUwata) {
                // Já existe: só o vínculo com a academia; a entrada é pelo Uwata ou pela senha que a conta já tem.
            } elseif ($usuario === null || $usuario->password === null) {
                $usuario ??= new User(['email' => $convite->email]);
                $usuario->forceFill(['name' => (string) $nome, 'password' => (string) $senha, 'email_verified_at' => now()])->save();
                $senhaDefinida = true;
            }

            if (! $convite->academia()->firstOrFail()->usuarios()->whereKey($usuario->id)->exists()) {
                $convite->academia()->firstOrFail()->usuarios()->attach($usuario->id, ['papel' => $convite->papel->value]);
            }

            $convite->update(['aceito_em' => now()]);
            Auditoria::registrar($usuario, 'equipe.convite_aceito', $convite->academia()->firstOrFail(), ['convite_id' => $convite->id, 'papel' => $convite->papel->value]);

            return [$usuario, $senhaDefinida];
        });
    }
}
