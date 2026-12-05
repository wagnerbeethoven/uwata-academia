<?php

/*
 * Prepara o banco e2e para as telas autenticadas: uma academia com dono, filial, plano, serviço, professor,
 * matrícula e uma entrada, e uma sessão já aberta para o dono. Imprime JSON com o que o Playwright precisa.
 * Sem login real: o Uwata não sobe no e2e. A sessão é gravada pelo próprio guard, como após um login.
 */

use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\Professor;
use App\Models\Servico;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;

chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('app.env') !== 'e2e') {
    fwrite(STDERR, "seed.php só roda com APP_ENV=e2e\n");
    exit(1);
}

$out = app(Tenant::class)->executarSemEscopo(function () {
    $academia = Academia::factory()->create(['nome' => 'Academia E2E', 'slug' => 'e2e-'.bin2hex(random_bytes(3))]);
    $dono = User::factory()->create(['name' => 'Dona E2E', 'password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    $filial = Filial::factory()->create(['academia_id' => $academia->id, 'nome' => 'Centro']);
    $plano = Plano::factory()->create(['academia_id' => $academia->id, 'nome' => 'Mensal']);
    $servico = Servico::factory()->create(['academia_id' => $academia->id, 'nome' => 'Musculação']);
    $plano->servicos()->attach($servico->id);
    $professor = Professor::factory()->create(['academia_id' => $academia->id, 'nome' => 'Prof E2E']);
    $matricula = Matricula::factory()->create([
        'academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id,
        'aluno_nome' => 'Bia Aluna', 'status' => MatriculaStatus::Ativa,
    ]);
    Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => now()->subMonth()->toDateString(), 'valor_centavos' => $matricula->preco_centavos, 'vencimento' => now()->subDays(3)->toDateString()]);
    Presenca::query()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'matricula_id' => $matricula->id, 'uwata_user_id' => $matricula->uwata_user_id, 'entrada_em' => now()]);

    return ['dono' => $dono, 'academia' => $academia, 'ids' => ['filial' => $filial->id, 'plano' => $plano->id, 'servico' => $servico->id, 'professor' => $professor->id, 'matricula' => $matricula->id]];
});

$session = app('session')->driver();
$session->start();
$session->put(Auth::guard('web')->getName(), $out['dono']->id);
$session->save();

$cookie = config('session.cookie');
$encrypter = app('encrypter');

echo json_encode([
    'slug' => $out['academia']->slug,
    'ids' => $out['ids'],
    'cookie' => ['name' => $cookie, 'value' => $encrypter->encrypt(CookieValuePrefix::create($cookie, $encrypter->getKey()).$session->getId(), false)],
]);
