<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Cria ou promove um membro da equipe (super-admin do painel interno, D7). A conta precisa existir no Uwata. */
#[Signature('equipe:adicionar {email : E-mail da conta no Uwata}')]
#[Description('Dá acesso de super-admin do painel interno a uma conta do Uwata')]
class CriarEquipe extends Command
{
    public function handle(): int
    {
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
