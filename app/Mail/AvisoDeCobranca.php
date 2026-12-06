<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\TipoDeAviso;
use App\Models\Cobranca;
use App\Support\Dinheiro;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Lembrete amigável de mensalidade, antes ou depois do vencimento. Tom de aviso, nunca de cobrança dura. */
class AvisoDeCobranca extends Mailable
{
    public function __construct(public Cobranca $cobranca, public TipoDeAviso $tipo, public string $academia) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->tipo) {
            TipoDeAviso::Lembrete => 'Sua mensalidade vence em breve',
            default => 'Sua mensalidade está em aberto',
        }.' · '.$this->academia);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.aviso-cobranca', with: [
            'reason' => 'Você recebe este e-mail porque a academia ativou avisos de mensalidade e este endereço está na sua matrícula.',
            'academia' => $this->academia,
            'aluno' => (string) ($this->cobranca->matricula->aluno_nome ?? 'aluno'),
            'competencia' => $this->cobranca->competencia->format('m/Y'),
            'valor' => Dinheiro::formatar($this->cobranca->valor_centavos),
            'vencimento' => $this->cobranca->vencimento->format('d/m/Y'),
            'antes' => $this->tipo === TipoDeAviso::Lembrete,
            'link' => $this->cobranca->link_pagamento,
        ]);
    }
}
