<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Define a senha e o segundo fator de quem é da equipe, para entrar por senha em /entrar, plano B do login com o Uwata (D22, D25). Roda no servidor, nunca pela web. */
class DefinirAcessoDaEquipe extends Command
{
    private const TAMANHO_MINIMO = 14;

    protected $signature = 'equipe:acesso {email : E-mail de quem já é da equipe (equipe:adicionar)} {--gerar : Gera uma senha forte e a mostra uma vez, sem perguntar (para rodar sem terminal interativo)}';

    protected $description = 'Define a senha e o segundo fator do login próprio da equipe do Uwata';

    public function handle(): int
    {
        $usuario = User::query()->where('email', (string) $this->argument('email'))->where('is_super_admin', true)->first();

        if ($usuario === null) {
            $this->error('Esse e-mail não é da equipe. Rode equipe:adicionar antes.');

            return self::FAILURE;
        }

        $gerada = (bool) $this->option('gerar');
        $senha = $gerada ? Str::password(24, symbols: false) : (string) $this->secret('Senha (mínimo '.self::TAMANHO_MINIMO.' caracteres)');

        if (mb_strlen($senha) < self::TAMANHO_MINIMO) {
            $this->error('A senha precisa ter pelo menos '.self::TAMANHO_MINIMO.' caracteres.');

            return self::FAILURE;
        }

        if (! $gerada && $senha !== (string) $this->secret('Repita a senha')) {
            $this->error('As senhas não conferem.');

            return self::FAILURE;
        }

        $segredo = Totp::novoSegredo();
        $usuario->forceFill(['password' => $senha, 'two_factor_secret' => $segredo])->save();

        $this->info('Acesso definido. Cadastre o segundo fator no aplicativo autenticador:');
        if ($gerada) {
            $this->line('Senha provisória: '.$senha);
            $this->warn('Troque a senha logo após entrar: /esqueci-senha cria uma nova e mantém o autenticador.');
        }
        $this->line('Chave: '.$segredo);
        $this->line('Link: '.Totp::uri($segredo, $usuario->email, config('app.name')));
        $this->warn('A chave aparece só agora. Para trocar o aparelho, rode este comando de novo.');

        return self::SUCCESS;
    }
}
