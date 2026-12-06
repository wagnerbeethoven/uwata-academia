<?php

use App\Enums\CobrancaStatus;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\User;
use App\Services\Carteirinha;
use App\Services\Catraca;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array{0: Academia, 1: Matricula, 2: Filial, 3: string} */
function cenarioCatraca(): array
{
    $academia = Academia::factory()->create();
    [$matricula, $filial] = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $matricula = Matricula::factory()->create([
            'academia_id' => $academia->id, 'filial_id' => $filial->id, 'aluno_nome' => 'Caio Reis',
            'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]),
        ]);

        return [$matricula, $filial];
    });

    return [$academia, $matricula, $filial, app(Catraca::class)->gerar($academia, null)];
}

it('opens the gate for a valid card, registers the entry and does not duplicate a quick repeat', function () {
    [$academia, $matricula, $filial, $chave] = cenarioCatraca();
    $codigo = app(Carteirinha::class)->codigo($matricula);

    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => $codigo, 'filial_id' => $filial->id])
        ->assertOk()->assertJson(['liberado' => true, 'aluno' => 'Caio Reis', 'atraso' => false, 'repetida' => false]);
    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => $codigo, 'filial_id' => $filial->id])
        ->assertOk()->assertJson(['liberado' => true, 'repetida' => true]);
    expect(app(Tenant::class)->executarSemEscopo(fn () => Presenca::query()->count()))->toBe(1);
});

it('lets an overdue student in but flags it', function () {
    [$academia, $matricula, $filial, $chave] = cenarioCatraca();
    app(Tenant::class)->executarSemEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'status' => CobrancaStatus::Pendente, 'vencimento' => now()->subDays(10)->toDateString()]));

    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => app(Carteirinha::class)->codigo($matricula), 'filial_id' => $filial->id])
        ->assertOk()->assertJson(['liberado' => true, 'atraso' => true]);
});

it('refuses a missing, wrong or revoked key', function () {
    [$academia, $matricula, $filial, $chave] = cenarioCatraca();
    $corpo = ['codigo' => app(Carteirinha::class)->codigo($matricula), 'filial_id' => $filial->id];

    $this->postJson('/catraca/entrada', $corpo)->assertUnauthorized();
    $this->withToken('cat_errada')->postJson('/catraca/entrada', $corpo)->assertUnauthorized();
    app(Catraca::class)->revogar($academia, null);
    $this->withToken($chave)->postJson('/catraca/entrada', $corpo)->assertUnauthorized();
    expect(app(Tenant::class)->executarSemEscopo(fn () => Presenca::query()->count()))->toBe(0);
});

it('does not open for a card or branch of another academia', function () {
    [, , $filial, $chave] = cenarioCatraca();
    [, $alheia, $filialAlheia] = cenarioCatraca();

    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => app(Carteirinha::class)->codigo($alheia), 'filial_id' => $filial->id])->assertForbidden()->assertJson(['liberado' => false]);
    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => 'x', 'filial_id' => $filialAlheia->id])->assertStatus(422);
});

it('refuses a suspended enrollment and keeps only the hash of the key', function () {
    [$academia, $matricula, $filial, $chave] = cenarioCatraca();
    app(Tenant::class)->executarSemEscopo(fn () => $matricula->update(['status' => 'suspensa']));

    $this->withToken($chave)->postJson('/catraca/entrada', ['codigo' => app(Carteirinha::class)->codigo($matricula), 'filial_id' => $filial->id])->assertForbidden()->assertJson(['liberado' => false]);
    expect($academia->fresh()->catraca_token_hash)->not->toBe($chave)->and(strlen($academia->fresh()->catraca_token_hash))->toBe(64);
});

it('shows the key once to the owner and hides the card from the reception', function () {
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $recepcao = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    $academia->usuarios()->attach($recepcao->id, ['papel' => 'recepcao']);

    $this->actingAs($dono)->post(route('academia.configuracoes.catraca.gerar', $academia))->assertRedirect();
    $chave = session('catraca_chave');
    expect($chave)->toStartWith('cat_');
    $this->get(route('academia.configuracoes.edit', $academia))->assertOk()->assertSee('Chave ativa');

    $this->actingAs($recepcao)->post(route('academia.configuracoes.catraca.gerar', $academia))->assertForbidden();
    $this->actingAs($dono)->delete(route('academia.configuracoes.catraca.revogar', $academia))->assertRedirect();
    expect($academia->fresh()->catraca_token_hash)->toBeNull();
});

it('opens for a face reader that sends the number registered on the device', function () {
    [$academia, $matricula, $filial, $chave] = cenarioCatraca();
    app(Tenant::class)->executarSemEscopo(fn () => $matricula->update(['id_externo' => '8841']));

    $this->withToken($chave)->postJson('/catraca/entrada', ['id_externo' => '8841', 'filial_id' => $filial->id])->assertOk()->assertJson(['liberado' => true, 'aluno' => 'Caio Reis']);
    $this->withToken($chave)->postJson('/catraca/entrada', ['id_externo' => '0000', 'filial_id' => $filial->id])->assertForbidden()->assertJson(['motivo' => 'pessoa não cadastrada']);
    [, $outra, $filialOutra, $chaveOutra] = cenarioCatraca();
    $this->withToken($chaveOutra)->postJson('/catraca/entrada', ['id_externo' => '8841', 'filial_id' => $filialOutra->id])->assertForbidden();
});

it('lets the staff register the device number, unique inside the academia', function () {
    [$academia, $matricula] = cenarioCatraca();
    $recepcao = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($recepcao->id, ['papel' => 'recepcao']);
    $outra = app(Tenant::class)->executarSemEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'filial_id' => $matricula->filial_id, 'plano_id' => $matricula->plano_id, 'id_externo' => '77',
    ]));

    $this->actingAs($recepcao)->put(route('academia.matriculas.leitor', [$academia, $matricula]), ['id_externo' => '8841'])->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $matricula->fresh()->id_externo))->toBe('8841');
    $this->put(route('academia.matriculas.leitor', [$academia, $matricula]), ['id_externo' => '77'])->assertSessionHasErrors('id_externo');
    $this->put(route('academia.matriculas.leitor', [$academia, $matricula]), ['id_externo' => ''])->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $matricula->fresh()->id_externo))->toBeNull();
});
