<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Apaga o autenticador de quem perdeu o aparelho. Na próxima entrada a pessoa ativa um novo (D23). Roda no servidor, nunca pela web. */
class ResetarSegundoFator extends Command
{
    protected $signature = 'equipe:resetar-2fa {email : E-mail de quem perdeu o aparelho}';

    protected $description = 'Remove o autenticador de uma conta para a pessoa ativar outro';

    public function handle(): int
    {
        $usuario = User::query()->whereRaw('lower(email) = ?', [mb_strtolower((string) $this->argument('email'))])->first();

        if ($usuario === null) {
            $this->error('Não existe conta com esse e-mail.');

            return self::FAILURE;
        }

        $usuario->forceFill(['two_factor_secret' => null])->save();
        $this->info('Autenticador removido. Dono, gestor e equipe terão de ativar outro na próxima entrada.');

        if ($usuario->is_super_admin) {
            $this->warn('Esta conta é da equipe do Uwata e não entra sem autenticador: rode equipe:acesso para definir um novo.');
        }

        return self::SUCCESS;
    }
}
