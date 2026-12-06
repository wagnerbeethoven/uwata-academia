<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RedefinirSenha extends Mailable
{
    public function __construct(public string $email, #[\SensitiveParameter] public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Redefinir a sua senha no '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.redefinir-senha', with: [
            'reason' => 'Você recebe este e-mail porque alguém pediu para redefinir a senha deste endereço. Se não foi você, ignore esta mensagem.',
            'link' => route('senha.redefinir', ['token' => $this->token, 'email' => $this->email]),
            'minutos' => (int) config('auth.passwords.users.expire'),
        ]);
    }
}
