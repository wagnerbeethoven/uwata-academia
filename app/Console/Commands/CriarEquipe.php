<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Cria ou promove um membro da equipe (super-admin do painel interno, D7). Sem --nome, a conta precisa existir no Uwata; com --nome, nasce local. */
#[Signature('equipe:adicionar {email : E-mail da pessoa} {--nome= : Cria a conta local com este nome, sem consultar o Uwata (D23)}')]
#[Description('Dá acesso de super-admin do painel interno, a uma conta do Uwata ou a uma conta local (--nome)')]
class CriarEquipe extends Command
{
    public function handle(): int
    {
        $nome = $this->option('nome');
        if (is_string($nome) && trim($nome) !== '') {
            $email = mb_strtolower(trim((string) $this->argument('email')));
            $usuario = User::query()->whereRaw('lower(email) = ?', [$email])->first() ?? new User(['email' => $email, 'name' => trim($nome)]);
            $usuario->forceFill(['is_super_admin' => true, 'email_verified_at' => $usuario->email_verified_at ?? now()])->save();
            $this->info("{$usuario->name} agora é da equipe. Defina o acesso com equipe:acesso.");

            return self::SUCCESS;
        }

        try {
            $conta = app(UwataClient::class)->userByEmail((string) $this->argument('email'));
        } catch (UwataUnavailable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($conta === null || ! $conta->active) {
            $this->error('Esse e-mail não tem conta ativa no Uwata.');

            return self::FAILURE;
        }

        $usuario = User::query()->firstOrCreate(['uwata_user_id' => $conta->id], ['name' => $conta->name, 'email' => $conta->email]);
        $usuario->forceFill(['is_super_admin' => true])->save();
        $this->info("{$conta->name} agora é da equipe.");

        return self::SUCCESS;
    }
}
