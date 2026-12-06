<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Texto de partida do contrato de matrícula e as variáveis que o modelo aceita. É um ponto de partida comum em academias,
 * não aconselhamento jurídico: a academia revisa com o advogado dela antes de usar.
 */
final class ContratoPadrao
{
    /** @var array<string, string> variável => o que ela vira */
    public const VARIAVEIS = [
        'aluno' => 'Nome do aluno',
        'academia' => 'Nome da academia',
        'cnpj' => 'CNPJ da academia (vazio se não informado)',
        'filial' => 'Filial da matrícula',
        'plano' => 'Nome do plano',
        'ciclo' => 'Ciclo do plano (mensal, trimestral...)',
        'valor' => 'Preço combinado, como R$ 129,90',
        'inicio' => 'Data de início',
        'fim' => 'Data final, ou "sem data final"',
    ];

    public const TITULO = 'Contrato de prestação de serviços de academia';

    public static function corpo(): string
    {
        return <<<'TXT'
CONTRATANTE: {{aluno}}.
CONTRATADA: {{academia}}, CNPJ {{cnpj}}, na unidade {{filial}}.

1. OBJETO. A CONTRATADA permite ao CONTRATANTE o uso das instalações e dos serviços incluídos no plano {{plano}} ({{ciclo}}), na unidade {{filial}}, nos horários de funcionamento divulgados.

2. VIGÊNCIA. O contrato vale de {{inicio}} até {{fim}}. Ao fim do prazo, a renovação depende de nova cobrança aceita pelo CONTRATANTE.

3. PREÇO E PAGAMENTO. O CONTRATANTE paga {{valor}} por ciclo do plano, por Pix, boleto ou na recepção, até a data de vencimento informada em cada cobrança. O preço combinado não muda durante o ciclo em andamento.

4. ATRASO. Pagamento em atraso pode ser cobrado com os encargos previstos em lei, e a CONTRATADA pode avisar o CONTRATANTE por mensagem. A CONTRATADA não impede a entrada do CONTRATANTE apenas por atraso, salvo se o regulamento da unidade dispuser de outra forma e o CONTRATANTE tiver sido avisado.

5. CANCELAMENTO. O CONTRATANTE pode pedir o cancelamento na recepção ou por escrito. As cobranças já pagas não são devolvidas pelo período já usufruído, e as cobranças futuras ainda não emitidas deixam de ser geradas a partir do cancelamento.

6. SAÚDE. O CONTRATANTE declara estar apto à prática de atividade física e se compromete a informar à CONTRATADA qualquer condição de saúde que afete o treino. A CONTRATADA pode pedir atestado médico.

7. USO DAS INSTALAÇÕES. O CONTRATANTE segue o regulamento da unidade e as orientações dos professores, cuida dos equipamentos e responde pelos danos que causar por mau uso. O acesso é pessoal e não pode ser cedido a terceiros.

8. DADOS PESSOAIS. A CONTRATADA trata os dados do CONTRATANTE para executar este contrato, cobrar, registrar a frequência e falar com ele sobre o contrato, conforme a Lei Geral de Proteção de Dados. O CONTRATANTE pode pedir acesso, correção ou eliminação dos seus dados à CONTRATADA.

9. FORO. As partes elegem o foro do domicílio do CONTRATANTE para resolver conflitos deste contrato.

Local e data: ______________________, ____/____/________.
TXT;
    }
}
