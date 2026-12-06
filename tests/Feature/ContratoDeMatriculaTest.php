<?php

use App\Enums\ContratoStatus;
use App\Enums\FormaDeAceite;
use App\Mail\ContratoPorEmail;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Contrato;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\ModeloDeContrato;
use App\Models\Plano;
use App\Models\User;
use App\Services\GerirContrato;
use App\Support\ContratoPadrao;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** @return array{0: Academia, 1: User, 2: Matricula, 3: Closure} */
function cenarioDeContrato(string $papel = 'dono'): array
{
    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $academia = Academia::factory()->create(['nome' => 'Forma Viva', 'documento' => '12.345.678/0001-90']);
    $pessoa = User::factory()->create();
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);
    $plano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id, 'nome' => 'Trimestral', 'preco_centavos' => 34900]));
    $filial = $semEscopo(fn () => Filial::factory()->create(['academia_id' => $academia->id, 'nome' => 'Zona Sul']));
    $matricula = $semEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'plano_id' => $plano->id, 'filial_id' => $filial->id,
        'aluno_nome' => 'Bia Souza', 'preco_centavos' => 34900, 'inicio' => '2026-12-01', 'fim' => '2027-03-01',
    ]));

    return [$academia, $pessoa, $matricula, $semEscopo];
}

function comTenant(Academia $academia, callable $acao): mixed
{
    $tenant = app(Tenant::class);
    $tenant->definir($academia->id);

    try {
        return $acao();
    } finally {
        $tenant->limpar();
    }
}

function salvarModeloPadrao(Academia $academia, User $dono): ModeloDeContrato
{
    return comTenant($academia, fn () => app(GerirContrato::class)->salvarModelo($dono, ContratoPadrao::TITULO, ContratoPadrao::corpo()));
}

it('ships a starter text that only uses known variables', function () {
    preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/', ContratoPadrao::corpo(), $m);

    expect(array_diff(array_unique($m[1]), array_keys(ContratoPadrao::VARIAVEIS)))->toBe([]);
});

it('lets only the owner edit the model, creating a new version each time', function () {
    [$academia, $dono] = cenarioDeContrato();
    $gestor = User::factory()->create();
    $academia->usuarios()->attach($gestor->id, ['papel' => 'gestor']);

    $this->actingAs($dono)->get(route('academia.contrato-modelo.edit', $academia))->assertOk()->assertSee('texto de partida')->assertSee('{{aluno}}', false);
    $texto = str_repeat('Cláusula do contrato de {{aluno}} com {{academia}}. ', 3);
    $this->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'Contrato Forma', 'corpo' => $texto])->assertRedirect();
    $this->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'Contrato Forma 2', 'corpo' => $texto.' Mais uma.'])->assertRedirect();

    $versoes = app(Tenant::class)->executarSemEscopo(fn () => ModeloDeContrato::query()->orderBy('versao')->get());
    expect($versoes->pluck('versao')->all())->toBe([1, 2])->and($versoes->pluck('ativo')->all())->toBe([false, true]);

    $this->actingAs($gestor)->get(route('academia.contrato-modelo.edit', $academia))->assertForbidden();
    $this->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'x', 'corpo' => $texto])->assertForbidden();
});

it('rejects unknown variables and too short texts in the model', function () {
    [$academia, $dono] = cenarioDeContrato();

    $this->actingAs($dono)->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'T', 'corpo' => str_repeat('Texto com {{cpf_do_aluno}} dentro. ', 3)])->assertSessionHasErrors('corpo');
    $this->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'T', 'corpo' => 'curto'])->assertSessionHasErrors('corpo');
    expect(app(Tenant::class)->executarSemEscopo(fn () => ModeloDeContrato::query()->count()))->toBe(0);
});

it('fills the contract with the matricula data and freezes it with a hash', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);

    $this->actingAs($dono)->post(route('academia.matriculas.contrato', [$academia, $matricula]))->assertRedirect();

    $contrato = app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->firstOrFail());
    expect($contrato->corpo)->toContain('Bia Souza')->toContain('Forma Viva')->toContain('12.345.678/0001-90')->toContain('Zona Sul')->toContain('Trimestral')
        ->toContain('R$ 349,00')->toContain('01/12/2026')->toContain('01/03/2027')->not->toContain('{{')
        ->and($contrato->status)->toBe(ContratoStatus::Pendente)
        ->and($contrato->integro())->toBeTrue()
        ->and($contrato->hash)->toBe(hash('sha256', $contrato->titulo."\n\n".$contrato->corpo))
        ->and($contrato->codigo())->toMatch('/^[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/');

    $this->get(route('academia.contratos.show', [$academia, $contrato]))->assertOk()->assertSee('Bia Souza')->assertSee($contrato->codigo())->assertSee('Aguardando assinatura');
});

it('does not change a generated contract when the model is edited, and generates only once per matricula', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);
    $primeiro = comTenant($academia, fn () => app(GerirContrato::class)->gerar(null, $matricula));

    $this->actingAs($dono)->put(route('academia.contrato-modelo.update', $academia), ['titulo' => 'Outro', 'corpo' => str_repeat('Texto novo de {{aluno}}. ', 5)]);
    $this->post(route('academia.matriculas.contrato', [$academia, $matricula]))->assertRedirect();

    expect(app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->count()))->toBe(1)
        ->and(app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->firstOrFail()->corpo))->toBe($primeiro->corpo);
});

it('says so when the academia has no model yet', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();

    $this->actingAs($dono)->post(route('academia.matriculas.contrato', [$academia, $matricula]))->assertRedirect(route('academia.matriculas.show', [$academia, $matricula]))->assertSessionHas('error');
    expect(app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->count()))->toBe(0);
});

it('lets reception register the signature once, and records who and how', function () {
    [$academia, $recepcao, $matricula] = cenarioDeContrato('recepcao');
    $dono = User::factory()->create();
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    salvarModeloPadrao($academia, $dono);
    $this->actingAs($recepcao)->post(route('academia.matriculas.contrato', [$academia, $matricula]));
    $contrato = app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->firstOrFail());

    $this->post(route('academia.contratos.assinar', [$academia, $contrato]), ['forma' => 'cartao'])->assertSessionHasErrors('forma');
    $this->post(route('academia.contratos.assinar', [$academia, $contrato]), ['forma' => 'papel'])->assertRedirect();
    $this->post(route('academia.contratos.assinar', [$academia, $contrato]), ['forma' => 'presencial'])->assertSessionHasErrors('contrato');

    $contrato = $contrato->fresh();
    expect($contrato->status)->toBe(ContratoStatus::Assinado)->and($contrato->forma_aceite)->toBe(FormaDeAceite::Papel)->and($contrato->registrado_por)->toBe($recepcao->id)->and($contrato->assinado_em)->not->toBeNull();
    $this->get(route('academia.contratos.show', [$academia, $contrato]))->assertSee('Assinatura registrada')->assertSee('Assinado em papel');
    expect(AuditoriaEvento::query()->where('acao', 'contrato.assinado')->count())->toBe(1);
});

it('refuses to sign a contract whose text no longer matches its hash', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);
    $this->actingAs($dono)->post(route('academia.matriculas.contrato', [$academia, $matricula]));
    $contrato = app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->firstOrFail());
    DB::table('contratos')->where('id', $contrato->id)->update(['corpo' => $contrato->corpo.' Cláusula inserida por fora.']);

    $this->post(route('academia.contratos.assinar', [$academia, $contrato]), ['forma' => 'papel'])->assertSessionHasErrors('contrato');
    expect($contrato->fresh()->status)->toBe(ContratoStatus::Pendente);
});

it('keeps contracts of other academies out of reach', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();
    [$outra, $outroDono, $matriculaAlheia] = cenarioDeContrato();
    salvarModeloPadrao($outra, $outroDono);
    $this->actingAs($outroDono)->post(route('academia.matriculas.contrato', [$outra, $matriculaAlheia]));
    $alheio = app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->firstOrFail());

    $this->actingAs($dono)->get(route('academia.contratos.show', [$academia, $alheio]))->assertNotFound();
    $this->post(route('academia.contratos.assinar', [$academia, $alheio]), ['forma' => 'papel'])->assertNotFound();
    $this->post(route('academia.matriculas.contrato', [$academia, $matriculaAlheia]))->assertNotFound();
    $this->get(route('academia.contratos.show', [$outra, $alheio]))->assertNotFound();
});

it('generates the contract right when the matricula is created and a model exists', function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']);
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => 700, 'nome' => 'Caio Lima', 'email' => 'caio@exemplo.com', 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true]])]);
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), [
        'email_aluno' => 'caio@exemplo.com', 'plano_id' => $matricula->plano_id, 'filial_id' => $matricula->filial_id, 'inicio' => '2026-12-05',
    ])->assertRedirect();

    $contrato = app(Tenant::class)->executarSemEscopo(fn () => Contrato::query()->whereHas('matricula', fn ($q) => $q->where('uwata_user_id', 700))->firstOrFail());
    expect($contrato->corpo)->toContain('Caio Lima')->toContain('05/12/2026');
});

it('shows the contract section on the matricula screen', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();

    $this->actingAs($dono)->get(route('academia.matriculas.show', [$academia, $matricula]))->assertOk()->assertSee('Gerar contrato');
    salvarModeloPadrao($academia, $dono);
    $this->post(route('academia.matriculas.contrato', [$academia, $matricula]));
    $this->get(route('academia.matriculas.show', [$academia, $matricula]))->assertOk()->assertSee('Aguardando assinatura')->assertSee('Abrir e imprimir');
});

it('sends the contract by e-mail with the code, and records who sent it', function () {
    Mail::fake();
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);
    $contrato = comTenant($academia, fn () => app(GerirContrato::class)->gerar(null, $matricula));
    app(Tenant::class)->executarSemEscopo(fn () => $matricula->update(['email' => 'bia@exemplo.com']));

    $this->actingAs($dono)->post(route('academia.contratos.enviar', [$academia, $contrato]))
        ->assertRedirect(route('academia.contratos.show', [$academia, $contrato]))->assertSessionHas('status');

    Mail::assertSent(ContratoPorEmail::class, fn (ContratoPorEmail $m) => $m->hasTo('bia@exemplo.com')
        && str_contains($m->render(), $contrato->codigo()) && str_contains($m->render(), 'aguarda a sua assinatura'));
    expect($contrato->fresh()->enviado_em)->not->toBeNull()
        ->and(app(Tenant::class)->executarSemEscopo(fn () => AuditoriaEvento::query()->where('acao', 'contrato.enviado')->count()))->toBe(1);
});

it('refuses to send a contract when the matricula has no e-mail', function () {
    Mail::fake();
    [$academia, $dono, $matricula] = cenarioDeContrato();
    salvarModeloPadrao($academia, $dono);
    $contrato = comTenant($academia, fn () => app(GerirContrato::class)->gerar(null, $matricula));

    $this->actingAs($dono)->post(route('academia.contratos.enviar', [$academia, $contrato]))->assertSessionHasErrors('contrato');

    Mail::assertNothingSent();
    expect($contrato->fresh()->enviado_em)->toBeNull();
});

it('does not send the contract of another academia', function () {
    Mail::fake();
    [$academia, $dono, $matricula] = cenarioDeContrato();
    [, , $outraMatricula] = cenarioDeContrato();
    $outra = app(Tenant::class)->executarSemEscopo(fn () => $outraMatricula->academia);
    salvarModeloPadrao($outra, User::factory()->create());
    $alheio = comTenant($outra, fn () => app(GerirContrato::class)->gerar(null, $outraMatricula));

    $this->actingAs($dono)->post(route('academia.contratos.enviar', [$academia, $alheio]))->assertNotFound();
    Mail::assertNothingSent();
});

it('saves the student e-mail with the contact and validates it', function () {
    [$academia, $dono, $matricula] = cenarioDeContrato();

    $this->actingAs($dono)->put(route('academia.matriculas.contato', [$academia, $matricula]), ['telefone' => '', 'email' => 'Bia@Exemplo.com'])->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $matricula->fresh()->email))->toBe('bia@exemplo.com');

    $this->put(route('academia.matriculas.contato', [$academia, $matricula]), ['email' => 'nao-e-email'])->assertSessionHasErrors('email');
});
