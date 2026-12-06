<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Contrato;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Cópia do contrato de matrícula para o aluno. Não é assinatura eletrônica: o aceite continua registrado pela academia (D24). */
class ContratoPorEmail extends Mailable
{
    public function __construct(public Contrato $contrato) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Seu contrato de matrícula em '.$this->contrato->academia->nome);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.contrato', with: [
            'reason' => 'Você recebe este e-mail porque a academia registrou este endereço na sua matrícula e enviou a cópia do contrato.',
            'academia' => $this->contrato->academia->nome,
            'titulo' => $this->contrato->titulo,
            'corpo' => $this->contrato->corpo,
            'codigo' => $this->contrato->codigo(),
            'assinado' => $this->contrato->assinado_em?->format('d/m/Y'),
        ]);
    }
}
