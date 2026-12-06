<?php

declare(strict_types=1);

namespace App\Support;

/** Traduz o código de auditoria (`matricula.criada`) para uma frase que o dono entende. Código novo sem frase aparece como está. */
final class AtividadeLegivel
{
    private const FRASES = [
        'academia.criada' => 'Academia cadastrada',
        'academia.configurada' => 'Dados da academia alterados',
        'matricula.criada' => 'Matrícula criada',
        'matricula.renovada' => 'Matrícula renovada',
        'matricula.ativa' => 'Matrícula reativada',
        'matricula.suspensa' => 'Matrícula suspensa',
        'matricula.cancelada' => 'Matrícula cancelada',
        'matricula.contato_atualizado' => 'Contato do aluno atualizado',
        'plano.criado' => 'Plano criado',
        'plano.atualizado' => 'Plano alterado',
        'plano.arquivado' => 'Plano arquivado',
        'plano.reativado' => 'Plano reativado',
        'plano.reajustado' => 'Preço de plano reajustado',
        'cobranca.criada' => 'Cobrança gerada',
        'cobranca.emitida' => 'Cobrança emitida no gateway',
        'cobranca.paga' => 'Cobrança marcada como paga',
        'cobranca.cancelada' => 'Cobrança cancelada',
        'presenca.registrada' => 'Entrada registrada',
        'professor.adicionado' => 'Professor adicionado',
        'contrato.modelo_salvo' => 'Modelo de contrato salvo',
        'contrato.gerado' => 'Contrato gerado',
        'contrato.assinado' => 'Contrato assinado',
        'equipe.convite_enviado' => 'Convite de equipe enviado',
        'equipe.convite_aceito' => 'Convite de equipe aceito',
        'equipe.convite_cancelado' => 'Convite de equipe cancelado',
        'equipe.membro_removido' => 'Pessoa removida da equipe',
    ];

    public static function frase(string $acao): string
    {
        return self::FRASES[$acao] ?? $acao;
    }

    /** Área do sistema, para filtrar: a parte antes do ponto. */
    public static function area(string $acao): string
    {
        return explode('.', $acao)[0];
    }

    /** @return array<string, string> */
    public static function areas(): array
    {
        return ['matricula' => 'Matrículas', 'cobranca' => 'Cobranças', 'contrato' => 'Contratos', 'equipe' => 'Equipe', 'presenca' => 'Frequência', 'academia' => 'Academia'];
    }
}
