<?php

use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Plano;
use App\Models\Servico;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function donoServ(): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    return [$academia, $dono];
}

function semEscopoServ(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

it('creates, edits and deactivates a servico, auditing each step', function () {
    [$academia, $dono] = donoServ();

    $this->actingAs($dono)->post(route('academia.servicos.store', $academia), ['nome' => 'Musculação'])->assertRedirect(route('academia.servicos.index', $academia));
    $s = semEscopoServ(fn () => Servico::query()->firstOrFail());
    expect($s->academia_id)->toBe($academia->id)->and($s->ativo)->toBeTrue();

    $this->actingAs($dono)->put(route('academia.servicos.update', [$academia, $s]), ['nome' => 'Musculação livre'])->assertRedirect();
    $this->actingAs($dono)->post(route('academia.servicos.alternar', [$academia, $s]))->assertRedirect();

    expect(semEscopoServ(fn () => $s->fresh()))->nome->toBe('Musculação livre')->ativo->toBeFalse()
        ->and(AuditoriaEvento::query()->pluck('acao')->all())->toBe(['servico.criado', 'servico.atualizado', 'servico.desativado']);
});

it('validates the servico name and renders the screens', function () {
    [$academia, $dono] = donoServ();
    $s = semEscopoServ(fn () => Servico::factory()->create(['academia_id' => $academia->id]));

    $this->actingAs($dono)->post(route('academia.servicos.store', $academia), ['nome' => ''])->assertSessionHasErrors('nome');
    $this->actingAs($dono)->get(route('academia.servicos.index', $academia))->assertOk();
    $this->actingAs($dono)->get(route('academia.servicos.create', $academia))->assertOk()->assertSee('Novo serviço');
    $this->actingAs($dono)->get(route('academia.servicos.edit', [$academia, $s]))->assertOk()->assertSee('Editar serviço');
});

it('blocks non-members and forged servico ids', function () {
    [$academia, $dono] = donoServ();
    [$outra] = donoServ();
    $intruso = User::factory()->create(['password' => null]);
    $alheio = semEscopoServ(fn () => Servico::factory()->create(['academia_id' => $outra->id, 'nome' => 'Alheio']));

    $this->actingAs($intruso)->get(route('academia.servicos.index', $academia))->assertNotFound();
    $this->actingAs($dono)->get(route('academia.servicos.edit', [$academia, $alheio]))->assertNotFound();
    $this->actingAs($dono)->put(route('academia.servicos.update', [$academia, $alheio]), ['nome' => 'X'])->assertNotFound();
    $this->actingAs($dono)->post(route('academia.servicos.alternar', [$academia, $alheio]))->assertNotFound();
    expect(semEscopoServ(fn () => $alheio->fresh()))->nome->toBe('Alheio')->ativo->toBeTrue();
});

it('attaches servicos to a plano on create and replaces them on update', function () {
    [$academia, $dono] = donoServ();
    [$a, $b] = semEscopoServ(fn () => [Servico::factory()->create(['academia_id' => $academia->id, 'nome' => 'Aulas']), Servico::factory()->create(['academia_id' => $academia->id, 'nome' => 'Piscina'])]);
    $base = ['nome' => 'Completo', 'preco' => '150,00', 'ciclo' => 'mensal'];

    $this->actingAs($dono)->post(route('academia.planos.store', $academia), $base + ['servicos' => [$a->id, $b->id]])->assertRedirect();
    $plano = semEscopoServ(fn () => Plano::query()->firstOrFail());
    expect(semEscopoServ(fn () => $plano->servicos()->pluck('nome')->all()))->toBe(['Aulas', 'Piscina']);

    $this->actingAs($dono)->put(route('academia.planos.update', [$academia, $plano]), $base + ['servicos' => [$b->id]])->assertRedirect();
    expect(semEscopoServ(fn () => $plano->servicos()->pluck('nome')->all()))->toBe(['Piscina']);

    $this->actingAs($dono)->put(route('academia.planos.update', [$academia, $plano]), $base)->assertRedirect();
    expect(semEscopoServ(fn () => $plano->servicos()->count()))->toBe(0);
});

it('refuses a servico id from another academia on a plano', function () {
    [$academia, $dono] = donoServ();
    [$outra] = donoServ();
    $alheio = semEscopoServ(fn () => Servico::factory()->create(['academia_id' => $outra->id]));

    $this->actingAs($dono)->post(route('academia.planos.store', $academia), ['nome' => 'P', 'preco' => '10', 'ciclo' => 'mensal', 'servicos' => [$alheio->id]])->assertSessionHasErrors('servicos.0');
    expect(semEscopoServ(fn () => Plano::query()->count()))->toBe(0);
});

it('lists the servicos of a plano on the plans screen and in the edit form', function () {
    [$academia, $dono] = donoServ();
    $plano = semEscopoServ(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $s = semEscopoServ(fn () => Servico::factory()->create(['academia_id' => $academia->id, 'nome' => 'Spinning']));
    semEscopoServ(fn () => $plano->servicos()->attach($s->id));

    $this->actingAs($dono)->get(route('academia.planos.index', $academia))->assertSee('Inclui: Spinning');
    $this->actingAs($dono)->get(route('academia.planos.edit', [$academia, $plano]))->assertSee('Spinning')->assertSee('checked', false);
});
