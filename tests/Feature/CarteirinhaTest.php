<?php

use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\User;
use App\Services\Carteirinha;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array{0: Academia, 1: User, 2: Matricula, 3: Filial} */
function cenarioCarteirinha(): array
{
    $academia = Academia::factory()->create();
    $recepcao = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($recepcao->id, ['papel' => 'recepcao']);
    [$matricula, $filial] = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $matricula = Matricula::factory()->create([
            'academia_id' => $academia->id, 'filial_id' => $filial->id, 'aluno_nome' => 'Bia Lima',
            'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]),
        ]);

        return [$matricula, $filial];
    });

    return [$academia, $recepcao, $matricula, $filial];
}

it('shows the student card with a QR code to the staff', function () {
    [$academia, $recepcao, $matricula] = cenarioCarteirinha();

    $this->actingAs($recepcao)->get(route('academia.matriculas.carteirinha', [$academia, $matricula]))->assertOk()->assertSee('Bia Lima')->assertSee('<svg', false);
});

it('registers the entry by reading the card and warns about overdue fees', function () {
    [$academia, $recepcao, $matricula, $filial] = cenarioCarteirinha();
    $codigo = app(Carteirinha::class)->codigo($matricula);

    $this->actingAs($recepcao)->post(route('academia.carteirinha.ler', $academia), ['codigo' => $codigo, 'filial_id' => $filial->id])
        ->assertRedirect(route('academia.carteirinha.leitor', $academia))->assertSessionHas('status', 'Entrada de Bia Lima registrada.');
    expect(app(Tenant::class)->executarSemEscopo(fn () => Presenca::query()->count()))->toBe(1);

    $this->post(route('academia.carteirinha.ler', $academia), ['codigo' => $codigo, 'filial_id' => $filial->id])->assertSessionHasErrors('codigo');
});

it('rejects a forged, altered or foreign card', function () {
    [$academia, $recepcao, $matricula, $filial] = cenarioCarteirinha();
    [, , $alheia] = cenarioCarteirinha();
    $servico = app(Carteirinha::class);

    foreach (['lixo', 'UA1.'.$academia->id.'.'.$matricula->id.'.0000000000000000', str_replace('.'.$matricula->id.'.', '.'.($matricula->id + 1).'.', $servico->codigo($matricula)), $servico->codigo($alheia)] as $ruim) {
        $this->actingAs($recepcao)->post(route('academia.carteirinha.ler', $academia), ['codigo' => $ruim, 'filial_id' => $filial->id])->assertSessionHasErrors('codigo');
    }
    expect(app(Tenant::class)->executarSemEscopo(fn () => Presenca::query()->count()))->toBe(0);
});

it('keeps guests and other academias away from the reader', function () {
    [$academia, , $matricula] = cenarioCarteirinha();
    [, $outraRecepcao] = cenarioCarteirinha();

    $this->get(route('academia.carteirinha.leitor', $academia))->assertRedirect(route('login'));
    $this->actingAs($outraRecepcao)->get(route('academia.carteirinha.leitor', $academia))->assertNotFound();
    $this->get(route('academia.matriculas.carteirinha', [$academia, $matricula]))->assertNotFound();
});

it('shows a big green result after a valid read and a red one after a refused read', function () {
    [$academia, $recepcao, $matricula, $filial] = cenarioCarteirinha();

    $this->actingAs($recepcao)->followingRedirects()->post(route('academia.carteirinha.ler', $academia), ['codigo' => app(Carteirinha::class)->codigo($matricula), 'filial_id' => $filial->id])
        ->assertSee('Entrada liberada')->assertSee('is-ok', false);
    $this->followingRedirects()->from(route('academia.carteirinha.leitor', $academia))->post(route('academia.carteirinha.ler', $academia), ['codigo' => 'lixo', 'filial_id' => $filial->id])
        ->assertSee('Entrada não registrada')->assertSee('is-erro', false);
});
