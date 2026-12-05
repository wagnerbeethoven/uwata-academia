<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Código de uso único por tempo (TOTP, RFC 6238) com SHA-1, 6 dígitos e janela de 30 segundos, o formato que
 * os aplicativos autenticadores aceitam. Só serve ao segundo fator do login da equipe (D22).
 */
final class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PASSO = 30;

    public static function novoSegredo(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function codigo(string $segredo, ?int $agora = null): string
    {
        return self::codigoDoPasso($segredo, intdiv($agora ?? time(), self::PASSO));
    }

    /** Aceita o passo atual e um para cada lado (relógios levemente fora). Devolve o passo aceito ou null. */
    public static function verificar(string $segredo, string $informado, ?int $agora = null): ?int
    {
        $informado = preg_replace('/\s+/', '', $informado) ?? '';

        if (! preg_match('/^\d{6}$/', $informado)) {
            return null;
        }

        $passoAtual = intdiv($agora ?? time(), self::PASSO);

        foreach ([0, -1, 1] as $desvio) {
            if (hash_equals(self::codigoDoPasso($segredo, $passoAtual + $desvio), $informado)) {
                return $passoAtual + $desvio;
            }
        }

        return null;
    }

    public static function uri(string $segredo, string $conta, string $emissor): string
    {
        return 'otpauth://totp/'.rawurlencode($emissor.':'.$conta).'?secret='.$segredo.'&issuer='.rawurlencode($emissor).'&algorithm=SHA1&digits=6&period=30';
    }

    private static function codigoDoPasso(string $segredo, int $passo): string
    {
        $hash = hash_hmac('sha1', pack('J', $passo), self::decodificar($segredo), true);
        $posicao = ord($hash[19]) & 0x0F;
        $numero = ((ord($hash[$posicao]) & 0x7F) << 24) | (ord($hash[$posicao + 1]) << 16) | (ord($hash[$posicao + 2]) << 8) | ord($hash[$posicao + 3]);

        return str_pad((string) ($numero % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32(string $binario): string
    {
        $bits = '';
        foreach (str_split($binario) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $saida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $saida .= self::ALFABETO[(int) bindec(str_pad($grupo, 5, '0'))];
        }

        return $saida;
    }

    private static function decodificar(string $base32): string
    {
        $bits = '';
        foreach (str_split(strtoupper($base32)) as $letra) {
            $posicao = strpos(self::ALFABETO, $letra);
            if ($posicao === false) {
                throw new \InvalidArgumentException('Segredo inválido.');
            }
            $bits .= str_pad(decbin($posicao), 5, '0', STR_PAD_LEFT);
        }

        $saida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $saida .= chr((int) bindec($byte));
            }
        }

        return $saida;
    }
}
