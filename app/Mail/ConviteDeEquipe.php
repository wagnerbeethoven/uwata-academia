<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Convite;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConviteDeEquipe extends Mailable
{
    public function __construct(public Convite $convite, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Você foi convidado para a equipe de '.$this->convite->academia->nome);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.convite-equipe', with: [
            'reason' => 'Você recebe este e-mail porque alguém da academia informou este endereço para convidar você para a equipe.',
            'academia' => $this->convite->academia->nome,
            'papel' => $this->convite->papel->rotulo(),
            'link' => route('convite.mostrar', $this->token),
            'validade' => $this->convite->expira_em->format('d/m/Y'),
        ]);
    }
}
