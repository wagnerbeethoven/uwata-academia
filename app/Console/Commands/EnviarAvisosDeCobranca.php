<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\EnviarAvisosPorEmail;
use Illuminate\Console\Command;

/** Manda os avisos de mensalidade por e-mail das academias que ligaram a opção. Roda todo dia pelo agendador. */
class EnviarAvisosDeCobranca extends Command
{
    protected $signature = 'avisos:enviar';

    protected $description = 'Envia por e-mail os lembretes e avisos de mensalidade em aberto';

    public function handle(EnviarAvisosPorEmail $avisos): int
    {
        $this->info($avisos->executar().' aviso(s) enviado(s).');

        return self::SUCCESS;
    }
}
