<?php

use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.uwata.url' => 'https://uwata.test/api/integracoes', 'services.uwata.token' => 'segredo-de-teste']);
});

function equipe(): User
{
    return User::factory()->create(['is_super_admin' => true, 'password' => null]);
}

function uwataUsuario(int $id = 900, string $email = 'dono@exemplo.com', bool $ativo = true): array
{
    return ['usuario' => ['id' => $id, 'nome' => 'Dona da Academia', 'email' => $email, 'email_verificado' => true, 'papeis' => ['trainer'], 'ativo' => $ativo]];
}

it('hides the panel from guests and from non-staff users', function () {
    $this->get(route('admin.academias.index'))->assertRedirect(route('login'));

    $comum = User::factory()->create();
    $this->actingAs($comum)->get(route('admin.academias.index'))->assertNotFound();
    $this->actingAs($comum)->get(route('admin.academias.create'))->assertNotFound();
    $this->actingAs($comum)->post(route('admin.academias.store'), ['nome' => 'X', 'email_dono' => 'a@b.co'])->assertNotFound();
    expect(Academia::query()->count())->toBe(0);
});

it('lets staff register an academia and links the owner from the Uwata', function () {
    Http::fake(['uwata.test/*' => Http::response(uwataUsuario(), 200)]);
    $ator = equipe();

    $this->actingAs($ator)->post(route('admin.academias.store'), [
        'nome' => 'Academia Forma', 'documento' => '12.345.678/0001-90', 'cor_primaria' => '#1a2b3c', 'email_dono' => 'dono@exemplo.com',
    ])->assertRedirect();

    $academia = Academia::query()->firstOrFail();
    expect($academia->slug)->toBe('academia-forma')
        ->and($academia->estaAtiva())->toBeTrue()
        ->and($academia->usuarios()->first()->uwata_user_id)->toBe(900)
        ->and($academia->usuarios()->first()->pivot->papel)->toBe('dono');

    $evento = AuditoriaEvento::query()->firstOrFail();
    expect($evento->acao)->toBe('academia.criada')->and($evento->ator_id)->toBe($ator->id);
});

it('refuses an owner e-mail that does not exist or is inactive in the Uwata', function () {
    Http::fake(['uwata.test/*' => Http::response([], 404)]);
    $this->actingAs(equipe())->post(route('admin.academias.store'), ['nome' => 'Forma', 'email_dono' => 'ninguem@exemplo.com'])
        ->assertSessionHasErrors('email_dono');

    Http::fake(['uwata.test/*' => Http::response(uwataUsuario(ativo: false), 200)]);
    $this->actingAs(equipe())->post(route('admin.academias.store'), ['nome' => 'Forma', 'email_dono' => 'dono@exemplo.com'])
        ->assertSessionHasErrors('email_dono');

    expect(Academia::query()->count())->toBe(0);
});

it('shows a clear error when the Uwata is down, without leaking the token', function () {
    Http::fake(['uwata.test/*' => Http::response('boom', 500)]);

    $resposta = $this->actingAs(equipe())->post(route('admin.academias.store'), ['nome' => 'Forma', 'email_dono' => 'dono@exemplo.com']);

    $resposta->assertSessionHasErrors('email_dono');
    expect(json_encode(session('errors')->getBag('default')->getMessages()))->not->toContain('segredo-de-teste');
    expect(Academia::query()->count())->toBe(0);
});

it('validates the form fields', function () {
    $this->actingAs(equipe())->post(route('admin.academias.store'), ['nome' => '', 'cor_primaria' => 'azul', 'email_dono' => 'nao-e-email'])
        ->assertSessionHasErrors(['nome', 'cor_primaria', 'email_dono']);
});

it('suspends and reactivates an academia, auditing each action', function () {
    $ator = equipe();
    $academia = Academia::factory()->create();

    $this->actingAs($ator)->post(route('admin.academias.suspender', $academia))->assertRedirect();
    expect($academia->fresh()->estaAtiva())->toBeFalse();

    $this->actingAs($ator)->post(route('admin.academias.reativar', $academia))->assertRedirect();
    expect($academia->fresh()->estaAtiva())->toBeTrue()
        ->and(AuditoriaEvento::query()->pluck('acao')->all())->toBe(['academia.suspensa', 'academia.reativada']);
});

it('updates the academia data and keeps the slug unique', function () {
    $ator = equipe();
    $a = Academia::factory()->create(['slug' => 'a']);
    Academia::factory()->create(['slug' => 'b']);

    $this->actingAs($ator)->put(route('admin.academias.update', $a), ['nome' => 'Nova', 'slug' => 'b'])->assertSessionHasErrors('slug');
    $this->actingAs($ator)->put(route('admin.academias.update', $a), ['nome' => 'Nova', 'slug' => 'a'])->assertRedirect();
    expect($a->fresh()->nome)->toBe('Nova');
});

it('does not let an academia owner suspend any academia', function () {
    $dono = User::factory()->create();
    $academia = Academia::factory()->create();
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    $this->actingAs($dono)->post(route('admin.academias.suspender', $academia))->assertNotFound();
    expect($academia->fresh()->estaAtiva())->toBeTrue();
});

it('renders the three panel screens', function () {
    $ator = equipe();
    $academia = Academia::factory()->create();

    $this->actingAs($ator)->get(route('admin.academias.index'))->assertOk()->assertSee($academia->nome);
    $this->actingAs($ator)->get(route('admin.academias.create'))->assertOk()->assertSee('E-mail do dono');
    $this->actingAs($ator)->get(route('admin.academias.edit', $academia))->assertOk()->assertSee('Suspender academia');
});
