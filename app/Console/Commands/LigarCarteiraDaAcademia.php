<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Academia;
use Illuminate\Console\Command;

/** Liga a academia à sua carteira no gateway (split, D17). Só a equipe do Uwata faz isso: define para onde o dinheiro vai. */
class LigarCarteiraDaAcademia extends Command
{
    protected $signature = 'academia:carteira {slug : slug da academia} {carteira : id da carteira (walletId) no gateway}';

    protected $description = 'Define a carteira da academia no gateway de pagamento';

    public function handle(): int
    {
        $academia = Academia::query()->where('slug', $this->argument('slug'))->first();
        if ($academia === null) {
            $this->error('Academia não encontrada.');

            return self::FAILURE;
        }

        $academia->update(['gateway_carteira_id' => (string) $this->argument('carteira')]);
        $this->info("Carteira ligada à academia {$academia->slug}.");

        return self::SUCCESS;
    }
}
