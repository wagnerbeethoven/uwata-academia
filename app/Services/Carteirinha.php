<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Matricula;

/**
 * Código da carteirinha do aluno, lido por QR na entrada. Formato `UA1.<academia>.<matrícula>.<assinatura>`, assinado com a
 * chave do app: não dá para inventar o código de outra matrícula, e nada pessoal viaja dentro dele.
 */
final class Carteirinha
{
    private const PREFIXO = 'UA1';

    public function codigo(Matricula $matricula): string
    {
        $base = self::PREFIXO.'.'.$matricula->academia_id.'.'.$matricula->id;

        return $base.'.'.$this->assinatura($base);
    }

    /** Devolve a matrícula (da academia atual) se o código for autêntico; senão null. */
    public function resolver(string $codigo): ?Matricula
    {
        $partes = explode('.', trim($codigo));
        if (count($partes) !== 4 || $partes[0] !== self::PREFIXO || ! ctype_digit($partes[1]) || ! ctype_digit($partes[2])) {
            return null;
        }

        $base = implode('.', array_slice($partes, 0, 3));
        if (! hash_equals($this->assinatura($base), $partes[3])) {
            return null;
        }

        // O escopo de academia do model garante que o código de outra academia não resolve aqui.
        return Matricula::query()->with('filial')->whereKey((int) $partes[2])->where('academia_id', (int) $partes[1])->first();
    }

    private function assinatura(string $base): string
    {
        return substr(hash_hmac('sha256', 'carteirinha|'.$base, (string) config('app.key')), 0, 16);
    }
}
