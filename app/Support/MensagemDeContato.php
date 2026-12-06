<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Cobranca;
use App\Models\Matricula;

/** Textos prontos da régua de contato. Curtos, no tom de quem fala com o aluno, sem culpar e sem expor valor além do necessário. */
final class MensagemDeContato
{
    public static function primeiroNome(Matricula $matricula): string
    {
        $nome = trim((string) $matricula->aluno_nome);

        return $nome === '' ? '' : explode(' ', $nome)[0];
    }

    private static function saudacao(Matricula $matricula): string
    {
        $nome = self::primeiroNome($matricula);

        return $nome === '' ? 'Olá!' : "Oi, {$nome}!";
    }

    public static function atraso(Matricula $matricula, Cobranca $cobranca, string $academia): string
    {
        return self::saudacao($matricula)." Aqui é da {$academia}. A mensalidade de ".$cobranca->competencia->format('m/Y')
            .' ('.Dinheiro::formatar($cobranca->valor_centavos).') venceu em '.$cobranca->vencimento->format('d/m')
            .'. Se já pagou, pode ignorar. Se precisar de ajuda ou de uma nova data, é só responder aqui.';
    }

    /** Aviso amigável antes do vencimento: quem recebeu o lembrete costuma pagar sem virar atraso. */
    public static function lembrete(Matricula $matricula, Cobranca $cobranca, string $academia): string
    {
        return self::saudacao($matricula)." Aqui é da {$academia}. Passando para lembrar que a mensalidade de ".$cobranca->competencia->format('m/Y')
            .' ('.Dinheiro::formatar($cobranca->valor_centavos).') vence em '.$cobranca->vencimento->format('d/m').'. Qualquer dúvida, é só responder aqui.';
    }

    public static function risco(Matricula $matricula, int $dias, string $academia): string
    {
        return self::saudacao($matricula)." Aqui é da {$academia}. Faz {$dias} dias que não te vemos por aqui e sentimos sua falta. "
            .'Aconteceu alguma coisa? Se o horário ou o treino não está encaixando, a gente ajusta com você.';
    }
}
